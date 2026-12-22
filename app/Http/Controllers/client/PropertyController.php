<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Lease;
use App\Models\Entity\Payment;
use App\Models\Entity\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PropertyController extends Controller
{
    // Show list of available properties with search/filters
    public function index(Request $request)
    {
        // Only show 'available' properties to clients
        $query = Property::where('status', Property::STATUS_AVAILABLE)->with('branch');

        // Keyword search
        if ($request->filled('q')) {
            $searchTerm = $request->q;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'like', "%{$searchTerm}%")
                    ->orWhere('location', 'like', "%{$searchTerm}%")
                    ->orWhere('address', 'like', "%{$searchTerm}%");
            });
        }

        // Location filter (with English → Dhivehi normalization)
        if ($request->filled('location')) {
            $location = match (strtolower(trim($request->location))) {
                'male', 'malé', 'malè', 'maley', 'mahle', 'malé city' => 'Malé',
                'hulhumale', 'hulhumalé', 'hulhumalè', 'hulhumalley', 'hulhumalay' => 'Hulhumalé',
                'villingili', 'vilingili', 'viligili', 'villingilli', 'vilingilly' => 'Villingili',
                default => $request->location,
            };
            $query->where('location', 'like', "%{$location}%");
        }

        // Bedrooms filter (minimum)
        if ($request->filled('bedrooms')) {
            $query->where('bedrooms', '>=', $request->bedrooms);
        }

        // Max rent filter
        if ($request->filled('max_rent')) {
            $query->where('monthly_rent', '<=', $request->max_rent);
        }

        // Property type filter (case-insensitive)
        if ($request->filled('property_type')) {
            $query->whereRaw('LOWER(property_type) = ?', [strtolower($request->property_type)]);
        }

        $properties = $query->latest()->paginate(12)->withQueryString();

        return view('client.properties.index', compact('properties'));
    }

    // Show single property details

    public function show(Property $property)
    {
        $client = auth()->check()
            ? auth()->user()->clientProfile
            : null;

        $lease = null;
        $application = null;
        $activeViewing = null;

        if ($client) {
            // Find an existing lease (ordered payment schedule)
            $lease = Lease::with(['payments' => fn ($q) => $q->orderBy('due_date')->orderBy('id')])
                ->where('property_id', $property->id)
                ->where('client_id', $client->id)
                ->whereIn('status', [
                    Lease::STATUS_PENDING_SIGNATURE,
                    Lease::STATUS_DRAFT,
                    Lease::STATUS_ACTIVE,
                ])
                ->latest()
                ->first();

            // Find an existing application
            $application = Application::where('client_id', $client->id)
                ->where('property_id', $property->id)
                ->whereIn('status', [
                    Application::STATUS_PENDING,
                    Application::STATUS_UNDER_REVIEW,
                    Application::STATUS_APPROVED,
                ])
                ->latest('submitted_at')
                ->first();

            // Find an upcoming viewing
            $activeViewing = $application?->viewings()
                ->active()
                ->where('scheduled_at', '>=', now())
                ->latest('scheduled_at')
                ->first();
        }

        // Restrict access to unavailable properties
        if (
            $property->status !== Property::STATUS_AVAILABLE
            && ! $lease
        ) {
            abort(404, 'Property not found or no longer available.');
        }

        $property->load([
            'owner.user',
            'branch',
        ]);

        $hasApplied = $application !== null;

        return view('client.properties.show', compact(
            'property',
            'hasApplied',
            'lease',
            'application',
            'activeViewing'
        ));
    }

    // Sign a pending lease agreement from the client side
    public function signLease(Request $request, Lease $lease)
    {
        $client = Auth::user()->clientProfile;

        if (! $client || $lease->client_id !== $client->id) {
            abort(403, 'Unauthorized action.');
        }

        if (! in_array($lease->status, [
            Lease::STATUS_PENDING_SIGNATURE,
            Lease::STATUS_DRAFT,
        ], true)) {
            return back()->with('error', 'This lease is not open for signing.');
        }

        if ($lease->client_signed_at) {
            return back()->with('error', 'You have already signed this lease.');
        }

        $data = $request->validate([
            'payment_method' => 'required|in:bank_transfer,cash,cheque,online',
        ]);

        try {
            DB::beginTransaction();

            $lease->update([
                'client_signed_at' => now(),
            ]);

            // Apply chosen payment method to ALL pending payments.
            // Do NOT overwrite due_date here — keep the staggered schedule from staff/owner.
            $lease->payments()
                ->where('status', Payment::STATUS_PENDING)
                ->update([
                    'payment_method' => $data['payment_method'],
                ]);

            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'SIGN_LEASE_CLIENT',
                'entity_type' => 'Lease',
                'entity_id' => $lease->id,
                'description' => "Client signed lease {$lease->lease_number} with payment method: {$data['payment_method']}.",
                'details' => [
                    'lease_id' => $lease->id,
                    'payment_method' => $data['payment_method'],
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            $lease->load(['owner.user', 'staff.user']);
            $recipients = collect([
                $lease->owner?->user,
                $lease->staff?->user,
            ])->filter()->unique('id');
            $this->notifyUsers($recipients,
                'Lease signed by client',
                "The client signed lease {$lease->lease_number}.",
                'lease_client_signed'
            );

            DB::commit();

            return back()->with(
                'success',
                'Lease signed successfully. Awaiting owner signature and staff final approval.'
            );

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with(
                'error',
                'Something went wrong: '.$e->getMessage()
            );
        }
    }

    // Show the client's submitted applications
    public function myApplications()
    {
        $client = Auth::user()->clientProfile;

        if (! $client) {
            abort(403, 'You do not have a Client profile.');
        }

        $applications = $client->applications()
            ->with('property')
            ->latest('submitted_at')
            ->paginate(10);

        return view('client.applications.list', compact('applications')); // updated to application path in client
    }

    // Show details of a single application
    public function showApplication(Application $application)
    {
        $client = Auth::user()->clientProfile;

        if (! $client || $application->client_id !== $client->id) {
            abort(403, 'Unauthorized action.');
        }

        $application->load(['property.branch', 'property.owner.user']);

        return view('client.applications.show', compact('application'));
    }

    // Store a new application for a property
    public function apply(Request $request, Property $property)
    {
        $client = Auth::user()->clientProfile;

        if (! $client) {
            abort(403, 'You do not have a Client profile.');
        }

        if ($property->status !== Property::STATUS_AVAILABLE) {
            return back()->with('error', 'This property is no longer available.');
        }

        // Prevent duplicate active applications (including approved ones)
        $existing = Application::where('client_id', $client->id)
            ->where('property_id', $property->id)
            ->whereIn('status', [
                Application::STATUS_PENDING,
                Application::STATUS_UNDER_REVIEW,
                Application::STATUS_APPROVED,
            ])
            ->exists();

        if ($existing) {
            return back()->with('error', 'You already have an active application for this property. Check your applications list to view it.');
        }

        try {
            DB::beginTransaction();

            $application = Application::create([
                'client_id' => $client->id,
                'property_id' => $property->id,
                'status' => Application::STATUS_PENDING,
                'submitted_at' => now(),
                'message' => null, // No message needed at application stage
            ]);

            // Audit Log
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'SUBMIT_APPLICATION',
                'entity_type' => 'Application',
                'entity_id' => $application->id,
                'description' => "Applied for property: {$property->title}.",
                'details' => [
                    'client_id' => $client->id,
                    'property_id' => $property->id,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            $property->loadMissing('owner.user');
            $this->notifyUsers(
                $this->branchTeamUsers((int) $property->branch_id)->merge([$property->owner?->user]),
                'New application received',
                "A client submitted an application for {$property->title}.",
                'application_submitted'
            );

            DB::commit();

            return back()
                ->with('success', 'Your application has been submitted! Our staff will review it shortly.')
                ->with('application_submitted', true);

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Something went wrong: '.$e->getMessage());
        }
    }

    // Withdraw an existing application
    public function withdraw(Application $application)
    {
        $client = Auth::user()->clientProfile;

        if (! $client || $application->client_id !== $client->id) {
            abort(403, 'Unauthorized action.');
        }

        if (! in_array($application->status, [Application::STATUS_PENDING, Application::STATUS_UNDER_REVIEW])) {
            return back()->with('error', 'You can only withdraw pending applications.');
        }

        $application->update([
            'status' => Application::STATUS_WITHDRAWN,
        ]);

        // Audit Log: Application Withdrawn
        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'WITHDRAW_APPLICATION',
            'entity_type' => 'Application',
            'entity_id' => $application->id,
            'description' => "Withdrew application for property: {$application->property->title}.",
            'details' => [
                'client_id' => $client->id,
                'property_id' => $application->property_id,
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $application->loadMissing('property.owner.user');
        $this->notifyUsers(
            $this->branchTeamUsers((int) $application->property?->branch_id)
                ->merge([$application->property?->owner?->user]),
            'Application withdrawn',
            "The application for {$application->property?->title} was withdrawn.",
            'application_withdrawn'
        );

        return back()->with('success', 'Application withdrawn successfully.');
    }
}
