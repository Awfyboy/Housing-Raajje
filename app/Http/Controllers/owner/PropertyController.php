<?php

namespace App\Http\Controllers\Owner;

use App\Enums\BranchLocations;
use App\Http\Controllers\Controller;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Branch;
use App\Models\Entity\Lease;
use App\Models\Entity\Payment;
use App\Models\Entity\Property;
use App\Models\Entity\PropertyRegistration;
use App\Models\Entity\Viewing;
use App\Models\Entity\ViewingFeedback;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PropertyController extends Controller
{
    // Show list of owner's properties
    public function index(Request $request)
    {
        // Get the authenticated owner's profile record
        $owner = Auth::user()->ownerProfile;

        if (! $owner) {
            abort(403, 'negative on Owner profile.');
        }

        // Fetch only properties belonging to this owner
        $properties = Property::where('owner_id', $owner->id)
            // Filter based on the status pill clicked (available, pending, rented, unavailable)
            ->when($request->filled('status'), function ($query) use ($request) {
                return $query->where('status', $request->status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString(); // Keeps the filter active when paginating

        return view('owner.properties.index', compact('properties'));
    }

    // Show the registration form for creating a new property
    public function create()
    {
        $owner = Auth::user()->ownerProfile;

        if (! $owner) {
            abort(403, 'You do not have an Owner profile.');
        }

        // Pass available branch locations for the dropdown
        $locations = BranchLocations::cases();

        return view('owner.properties.create', compact('locations'));
    }

    // Handle the form submission when registering a new property
    public function store(Request $request)
    {
        $owner = Auth::user()->ownerProfile;

        if (! $owner) {
            abort(403, 'You do not have an Owner profile.');
        }

        // Validate incoming property details
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'property_type' => 'required|in:apartment,flat,studio,house,room',
            'bedrooms' => 'required|integer|min:1',
            'bathrooms' => 'nullable|integer|min:1',
            'address' => 'required|string|max:255',
            // Location must match a valid BranchLocations enum and an existing branch slug
            'location' => ['required', Rule::enum(BranchLocations::class), Rule::exists('branches', 'location')],
            'monthly_rent' => 'required|numeric|min:0',
            'image' => 'nullable|image|max:2048',
        ]);

        // Resolve which regional branch this property belongs to based on location enum
        $branchLocation = BranchLocations::from($data['location']);
        $branch = Branch::where('location', $branchLocation->value)->firstOrFail();

        // --- IMAGE UPLOAD ---
        // Save uploaded photo into public/images/properties/
        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = 'property_'.time().'_'.uniqid().'.'.$file->getClientOriginalExtension();
            $destDir = public_path('images/properties');
            if (! is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }
            $file->move($destDir, $filename);
            $imagePath = 'images/properties/'.$filename;
        }

        try {
            DB::beginTransaction();

            // 1. Create the Property (Status: Pending until staff/admin approves)
            $property = Property::create([
                'owner_id' => $owner->id,
                'branch_id' => $branch->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'image_path' => $imagePath,
                'property_type' => $data['property_type'],
                'bedrooms' => $data['bedrooms'],
                'bathrooms' => $data['bathrooms'] ?? null,
                'address' => $data['address'],
                'location' => $branchLocation->label(),
                'monthly_rent' => $data['monthly_rent'],
                'status' => Property::STATUS_PENDING,
            ]);

            // 2. Create the Registration Record for Staff/Admin Approval queue
            PropertyRegistration::create([
                'property_id' => $property->id,
                'submitted_by' => Auth::id(),
                'status' => PropertyRegistration::STATUS_PENDING,
                'submitted_at' => now(),
            ]);

            // Audit Log: Property Submitted
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'SUBMIT_PROPERTY',
                'entity_type' => 'Property',
                'entity_id' => $property->id,
                'description' => "Submitted new property for approval: {$property->title}.",
                'ip_address' => request()->ip(),
            ]);

            $this->notifyUsers(
                $this->branchTeamUsers((int) $branch->id),
                'Property registration submitted',
                "A new property, {$property->title}, is waiting for branch review.",
                'property_submitted'
            );

            DB::commit();

            return redirect()->route('owner.properties.index')
                ->with('success', 'Property submitted successfully! It is now pending admin approval.');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Something went wrong: '.$e->getMessage());
        }
    }

    // Show single property details, lease signing section, and viewing insights
    public function show(Property $property)
    {
        $owner = Auth::user()->ownerProfile;

        // Ensure the logged-in owner actually owns this property
        if (! $owner || $property->owner_id !== $owner->id) {
            abort(403, 'Unauthorized action.');
        }

        // Load registration history and branch info
        $property->load(['registrations', 'branch']);

        // Find any lease ready for signing or currently active for this property
        $lease = Lease::with(['payments' => fn ($q) => $q->orderBy('due_date')->orderBy('id')])
            ->where('property_id', $property->id)
            ->where('owner_id', $owner->id)
            ->whereIn('status', [
                Lease::STATUS_PENDING_SIGNATURE,
                Lease::STATUS_DRAFT,
                Lease::STATUS_ACTIVE,
            ])
            ->latest()
            ->first();

        // Find completed staff-escorted viewings for this property
        $completedViewings = Viewing::query()
            ->where('status', Viewing::STATUS_COMPLETED)
            ->whereNotNull('staff_id')
            ->whereHas('application', fn ($query) => $query->where('property_id', $property->id)
            );

        $totalViewings = (clone $completedViewings)->count();

        // Count reasons given by clients who were not interested
        $reasonCounts = ViewingFeedback::query()
            ->where('interested', false)
            ->whereNotNull('reason_category')
            ->whereHas('viewing', function ($query) use ($property): void {
                $query->where('status', Viewing::STATUS_COMPLETED)
                    ->whereNotNull('staff_id')
                    ->whereHas('application', fn ($applicationQuery) => $applicationQuery->where('property_id', $property->id)
                    );
            })
            ->selectRaw('reason_category, COUNT(*) as total')
            ->groupBy('reason_category')
            ->pluck('total', 'reason_category');

        // Calculate viewing feedback statistics (% + counts)
        $viewingReasonStats = collect(ViewingFeedback::REJECTION_REASONS)
            ->map(function (string $label, string $reason) use (
                $reasonCounts,
                $totalViewings
            ): array {
                $count = (int) $reasonCounts->get($reason, 0);

                return [
                    'label' => $label,
                    'count' => $count,
                    'percentage' => $totalViewings > 0
                        ? round(($count / $totalViewings) * 100, 1)
                        : 0,
                ];
            })
            ->filter(fn (array $stat): bool => $stat['count'] > 0)
            ->values();

        // Get paginated anonymized viewing timeline for the property
        $viewingTimeline = (clone $completedViewings)
            ->with(['feedback'])
            ->orderByRaw('COALESCE(completed_at, scheduled_at) DESC')
            ->paginate(10, ['*'], 'viewings_page');

        return view('owner.properties.show', compact(
            'property',
            'lease',
            'totalViewings',
            'viewingReasonStats',
            'viewingTimeline'
        ));
    }

    // Sign a pending lease agreement from the owner side
    public function signLease(Request $request, Lease $lease)
    {
        $owner = Auth::user()->ownerProfile;

        // Ensure this lease belongs to the authenticated owner
        if (! $owner || $lease->owner_id !== $owner->id) {
            abort(403, 'Unauthorized action.');
        }

        // Only leases awaiting signatures can be signed
        if (! in_array($lease->status, [
            Lease::STATUS_PENDING_SIGNATURE,
            Lease::STATUS_DRAFT,
        ], true)) {
            return back()->with('error', 'This lease is not open for signing.');
        }

        // Prevent duplicate signatures
        if ($lease->owner_signed_at) {
            return back()->with('error', 'You have already signed this lease.');
        }

        $data = $request->validate([
            'payment_due_date' => ['nullable', 'date'],
            'payment_method' => ['nullable', 'in:bank_transfer,cash,cheque,online'],
        ]);

        try {
            DB::beginTransaction();

            // Record owner signature timestamp
            $lease->update([
                'owner_signed_at' => now(),
            ]);

            // Optional: apply chosen payment method to pending payments (if provided)
            if (! empty($data['payment_method'])) {
                $lease->payments()
                    ->where('status', Payment::STATUS_PENDING)
                    ->update([
                        'payment_method' => $data['payment_method'],
                    ]);
            }

            // Adjust upfront payment due dates (advance & deposit) to the chosen date.
            // Monthly rent rows keep their existing schedule.
            if (! empty($data['payment_due_date'])) {
                $dueDate = Carbon::parse($data['payment_due_date'])->toDateString();

                $lease->payments()
                    ->where('status', Payment::STATUS_PENDING)
                    ->whereIn('payment_type', ['advance', 'deposit'])
                    ->update([
                        'due_date' => $dueDate,
                    ]);
            }

            // Repair/re-align pending monthly rent rows in case they were flattened
            $this->alignPendingRentSchedule($lease);

            // Audit Log: Lease signed by owner
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'SIGN_LEASE_OWNER',
                'entity_type' => 'Lease',
                'entity_id' => $lease->id,
                'description' => "Owner signed lease {$lease->lease_number}.",
                'ip_address' => request()->ip(),
            ]);

            $lease->load(['client.user', 'staff.user']);
            $recipients = collect([
                $lease->client?->user,
                $lease->staff?->user,
            ])->filter()->unique('id');
            $this->notifyUsers($recipients,
                'Lease signed by owner',
                "The owner signed lease {$lease->lease_number}.",
                'lease_owner_signed'
            );

            DB::commit();

            return back()->with(
                'success',
                'Lease agreement signed successfully! Staff will review the signed lease for final activation.'
            );

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with(
                'error',
                'Something went wrong: '.$e->getMessage()
            );
        }
    }

    // Ensuring rent schedule
    private function alignPendingRentSchedule(Lease $lease): void
    {
        $start = Carbon::parse($lease->start_date);

        $monthlyRent = (float) $lease->monthly_rent;
        $advanceAmount = (float) $lease->advance_payment;

        $advanceCoversMonths = $advanceAmount > 0
            ? max(1, (int) floor($advanceAmount / $monthlyRent))
            : 0;

        $rents = $lease->payments()
            ->where('payment_type', 'rent')
            ->orderBy('id')
            ->get();

        $monthOffset = $advanceCoversMonths;

        foreach ($rents as $rent) {
            // Only adjust pending/overdue (not already paid) rent rows
            if ($rent->status !== Payment::STATUS_PAID) {
                $dueDate = $start->copy()->addMonthsNoOverflow($monthOffset);

                $rent->update([
                    'due_date' => $dueDate->toDateString(),
                ]);
            }

            $monthOffset++;
        }
    }

    // Show the edit form for rejected/pending properties
    public function edit(Property $property)
    {
        $owner = Auth::user()->ownerProfile;

        // Ensure the owner owns this property before editing
        if (! $owner || $property->owner_id !== $owner->id) {
            abort(403, 'Unauthorized action.');
        }

        // Load current branch if not already loaded, and pass location options
        $property->loadMissing('branch');
        $locations = BranchLocations::cases();

        return view('owner.properties.edit', compact('property', 'locations'));
    }

    // Handle the edit form submission and resubmit for approval
    public function update(Request $request, Property $property)
    {
        $owner = Auth::user()->ownerProfile;

        if (! $owner || $property->owner_id !== $owner->id) {
            abort(403, 'Unauthorized action.');
        }

        // Validate updated property details
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'property_type' => 'required|in:apartment,flat,studio,house,room',
            'bedrooms' => 'required|integer|min:1',
            'bathrooms' => 'nullable|integer|min:1',
            'address' => 'required|string|max:255',
            'location' => ['required', Rule::enum(BranchLocations::class), Rule::exists('branches', 'location')],
            'monthly_rent' => 'required|numeric|min:0',
            'image' => 'nullable|image|max:2048',
        ]);

        $branchLocation = BranchLocations::from($data['location']);
        $branch = Branch::where('location', $branchLocation->value)->firstOrFail();

        // --- IMAGE UPLOAD (only replace if a new file is provided) ---
        $imagePath = $property->image_path;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = 'property_'.time().'_'.uniqid().'.'.$file->getClientOriginalExtension();
            $destDir = public_path('images/properties');
            if (! is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }
            $file->move($destDir, $filename);
            $imagePath = 'images/properties/'.$filename;
        }

        try {
            DB::beginTransaction();

            // 1. Update the Property and reset status back to Pending for re-review
            $property->update([
                'branch_id' => $branch->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'image_path' => $imagePath,
                'property_type' => $data['property_type'],
                'bedrooms' => $data['bedrooms'],
                'bathrooms' => $data['bathrooms'] ?? null,
                'address' => $data['address'],
                'location' => $branchLocation->label(),
                'monthly_rent' => $data['monthly_rent'],
                'status' => Property::STATUS_PENDING, // Reset to pending for staff/admin re-approval
            ]);

            // 2. Reset the latest Registration status so it reappears in the approval queue
            $registration = $property->registrations()->latest()->first();
            if ($registration) {
                $registration->update([
                    'status' => PropertyRegistration::STATUS_PENDING,
                    'submitted_at' => now(),
                    'reviewed_at' => null,
                    'reviewed_by' => null,
                    'rejection_reason' => null,
                ]);
            }

            // Audit Log: Property Resubmitted
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'RESUBMIT_PROPERTY',
                'entity_type' => 'Property',
                'entity_id' => $property->id,
                'description' => "Updated and resubmitted property for approval: {$property->title}.",
                'ip_address' => request()->ip(),
            ]);

            $this->notifyUsers(
                $this->branchTeamUsers((int) $branch->id),
                'Property resubmitted',
                "{$property->title} was updated and is waiting for review.",
                'property_resubmitted'
            );

            DB::commit();

            return redirect()->route('owner.properties.index')
                ->with('success', 'Property updated and resubmitted for approval!');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Something went wrong: '.$e->getMessage());
        }
    }

    // Delete the property permanently
    public function destroy(Property $property)
    {
        $owner = Auth::user()->ownerProfile;

        if (! $owner || $property->owner_id !== $owner->id) {
            abort(403, 'Unauthorized action.');
        }

        $title = $property->title;
        $propertyId = $property->id;

        // Audit Log: Property Deleted (Log before deleting so we retain the ID and title)
        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'DELETE_PROPERTY',
            'entity_type' => 'Property',
            'entity_id' => $propertyId,
            'description' => "Deleted property: {$title}.",
            'ip_address' => request()->ip(),
        ]);

        $branchTeam = $this->branchTeamUsers((int) $property->branch_id);
        $property->delete();

        $this->notifyUsers(
            $branchTeam,
            'Property removed',
            "{$title} was removed by its owner.",
            'property_deleted'
        );

        return redirect()->route('owner.properties.index')
            ->with('success', 'Property deleted successfully.');
    }
}
