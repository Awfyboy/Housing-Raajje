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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PropertyController extends Controller
{
    // Show list of owner's properties
    public function index(Request $request)
    {
        $owner = Auth::user()->ownerProfile;

        if (! $owner) {
            abort(403, 'negative on Owner profile.');
        }

        $properties = Property::where('owner_id', $owner->id)
            // Filter based on the pill clicked
            ->when($request->filled('status'), function ($query) use ($request) {
                return $query->where('status', $request->status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString(); // Keeps the filter active when paginating

        return view('owner.properties.index', compact('properties'));
    }

    // Show the registration form
    public function create()
    {
        $owner = Auth::user()->ownerProfile;

        if (! $owner) {
            abort(403, 'You do not have an Owner profile.');
        }

        $locations = BranchLocations::cases();

        return view('owner.properties.create', compact('locations'));
    }

    // Handle the form submission
    public function store(Request $request)
    {
        $owner = Auth::user()->ownerProfile;

        if (! $owner) {
            abort(403, 'You do not have an Owner profile.');
        }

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

        // --- IMAGE UPLOAD ---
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

            // 1. Create the Property (Status: Pending)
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

            // 2. Create the Registration Record for Admin Approval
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

            DB::commit();

            return redirect()->route('owner.properties.index')
                ->with('success', 'Property submitted successfully! It is now pending admin approval.');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Something went wrong: '.$e->getMessage());
        }
    }


    // Show single property details
    public function show(Property $property)
    {
        $owner = Auth::user()->ownerProfile;

        if (! $owner || $property->owner_id !== $owner->id) {
            abort(403, 'Unauthorized action.');
        }

        $property->load(['registrations', 'branch']);

        // Find any lease ready for signing or currently active
        $lease = Lease::with('payments')
            ->where('property_id', $property->id)
            ->where('owner_id', $owner->id)
            ->whereIn('status', [
                Lease::STATUS_PENDING_SIGNATURE,
                Lease::STATUS_DRAFT,
                Lease::STATUS_ACTIVE,
            ])
            ->latest()
            ->first();

        // Find completed viewings for this property
        $completedViewings = Viewing::query()
            ->where('status', Viewing::STATUS_COMPLETED)
            ->whereNotNull('staff_id')
            ->whereHas('application', fn ($query) =>
                $query->where('property_id', $property->id)
            );

        $totalViewings = (clone $completedViewings)->count();

        // Count reasons given by clients who were not interested
        $reasonCounts = ViewingFeedback::query()
            ->where('interested', false)
            ->whereNotNull('reason_category')
            ->whereHas('viewing', function ($query) use ($property): void {
                $query->where('status', Viewing::STATUS_COMPLETED)
                    ->whereNotNull('staff_id')
                    ->whereHas('application', fn ($applicationQuery) =>
                        $applicationQuery->where('property_id', $property->id)
                    );
            })
            ->selectRaw('reason_category, COUNT(*) as total')
            ->groupBy('reason_category')
            ->pluck('total', 'reason_category');

        // Calculate viewing feedback statistics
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

        // Get viewing history for the property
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

        if (! $owner || $lease->owner_id !== $owner->id) {
            abort(403, 'Unauthorized action.');
        }

        if (! in_array($lease->status, [
            Lease::STATUS_PENDING_SIGNATURE,
            Lease::STATUS_DRAFT,
        ], true)) {
            return back()->with('error', 'This lease is not open for signing.');
        }

        if ($lease->owner_signed_at) {
            return back()->with('error', 'You have already signed this lease.');
        }

        // Optional: owner can confirm or adjust the payment due date
        $data = $request->validate([
            'payment_due_date' => 'nullable|date',
        ]);

        try {
            DB::beginTransaction();

            // Record owner signature timestamp
            $lease->update([
                'owner_signed_at' => now(),
            ]);

            // Apply the specified due date to pending payments
            if (! empty($data['payment_due_date'])) {
                $lease->payments()
                    ->where('status', Payment::STATUS_PENDING)
                    ->update([
                        'due_date' => $data['payment_due_date'],
                    ]);
            }

            // Audit Log: Lease signed by owner
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'SIGN_LEASE_OWNER',
                'entity_type' => 'Lease',
                'entity_id' => $lease->id,
                'description' => "Owner signed lease {$lease->lease_number}.",
                'ip_address' => request()->ip(),
            ]);

            DB::commit();

            return back()->with(
                'success',
                'Lease signed successfully. Awaiting staff final approval.'
            );

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with(
                'error',
                'Something went wrong: ' . $e->getMessage()
            );
        }
    }

    // Show the edit form for rejected/pending properties
    public function edit(Property $property)
    {
        $owner = Auth::user()->ownerProfile;

        if (! $owner || $property->owner_id !== $owner->id) {
            abort(403, 'Unauthorized action.');
        }

        $property->loadMissing('branch');
        $locations = BranchLocations::cases();

        return view('owner.properties.edit', compact('property', 'locations'));
    }

    // Handle the edit form submission
    public function update(Request $request, Property $property)
    {
        $owner = Auth::user()->ownerProfile;

        if (! $owner || $property->owner_id !== $owner->id) {
            abort(403, 'Unauthorized action.');
        }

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

        // --- IMAGE UPLOAD (only if a new file is provided) ---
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

            // 1. Update the Property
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
                'status' => Property::STATUS_PENDING, // Reset to pending
            ]);

            // 2. Reset the Registration status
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

            DB::commit();

            return redirect()->route('owner.properties.index')
                ->with('success', 'Property updated and resubmitted for approval!');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Something went wrong: '.$e->getMessage());
        }
    }

    // Delete the property
    public function destroy(Property $property)
    {
        $owner = Auth::user()->ownerProfile;

        if (! $owner || $property->owner_id !== $owner->id) {
            abort(403, 'Unauthorized action.');
        }

        $title = $property->title;
        $propertyId = $property->id;

        // Audit Log: Property Deleted (Log before deleting so we have the ID)
        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'DELETE_PROPERTY',
            'entity_type' => 'Property',
            'entity_id' => $propertyId,
            'description' => "Deleted property: {$title}.",
            'ip_address' => request()->ip(),
        ]);

        $property->delete();

        return redirect()->route('owner.properties.index')
            ->with('success', 'Property deleted successfully.');
    }
}
