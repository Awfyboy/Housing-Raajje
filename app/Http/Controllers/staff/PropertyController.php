<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Property;
use App\Models\Entity\PropertyRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PropertyController extends Controller
{
    // View all properties in the branch with search and filter
    public function index(Request $request)
    {
        $branchId = Auth::user()->branch_id;
        $search = $request->input('search');
        $statusFilter = $request->input('status');

        $properties = Property::query()
            ->with(['owner.user'])
            ->where('branch_id', $branchId)
            ->where('status', '!=', Property::STATUS_PENDING) // <--- ADD THIS
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->when($statusFilter, function ($query, $statusFilter) {
                return $query->where('status', $statusFilter);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('staff.properties.index', compact('properties', 'search', 'statusFilter'));
    }

    // Show property details, history, and pending actions
    public function show(Property $property)
    {
        if ($property->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized action.');
        }

        // Load the history and submitter/reviewer info
        $property->load([
            'owner.user',
            'branch',
            'registrations' => fn ($q) => $q->latest('submitted_at'),
            'registrations.submitter',
            'registrations.reviewer',
        ]);

        return view('staff.properties.show', compact('property'));
    }

    // View the pending registration queue
    public function registrations()
    {
        $branchId = Auth::user()->branch_id;

        $registrations = PropertyRegistration::query()
            ->with(['property.owner.user', 'submitter'])
            ->whereHas('property', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            })
            ->where('status', PropertyRegistration::STATUS_PENDING)
            ->latest('submitted_at')
            ->paginate(15);

        return view('staff.properties.registrations', compact('registrations'));
    }

    // Approve a registration
    public function approve(Property $property)
    {
        if ($property->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized action.');
        }

        $reg = $property->registrations()
            ->where('status', PropertyRegistration::STATUS_PENDING)
            ->latest('submitted_at')
            ->first();

        if (! $reg) {
            return back()->with('error', 'No pending registration found for this property.');
        }

        DB::transaction(function () use ($reg, $property) {
            $reg->update([
                'status' => PropertyRegistration::STATUS_APPROVED,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            $property->update(['status' => Property::STATUS_AVAILABLE]);

            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'APPROVE_PROPERTY',
                'entity_type' => 'Property',
                'entity_id' => $property->id,
                'description' => "Approved property registration for: {$property->title}.",
                'ip_address' => request()->ip(),
            ]);
        });

        $property->loadMissing('owner.user');
        $this->notifyUsers(
            [$property->owner?->user],
            'Property approved',
            "{$property->title} has been approved and is now available.",
            'property_approved'
        );

        return back()->with('status', "Property \"{$property->title}\" approved and published.");
    }

    // Reject a registration
    public function reject(Request $request, Property $property)
    {
        if ($property->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized action.');
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $reg = $property->registrations()
            ->where('status', PropertyRegistration::STATUS_PENDING)
            ->latest('submitted_at')
            ->first();

        if (! $reg) {
            return back()->with('error', 'No pending registration found for this property.');
        }

        $reg->update([
            'status' => PropertyRegistration::STATUS_REJECTED,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'rejection_reason' => $data['reason'],
        ]);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'REJECT_PROPERTY',
            'entity_type' => 'Property',
            'entity_id' => $property->id,
            'description' => "Rejected property registration for: {$property->title}. Reason: {$data['reason']}",
            'ip_address' => request()->ip(),
        ]);

        $property->loadMissing('owner.user');
        $this->notifyUsers(
            [$property->owner?->user],
            'Property needs changes',
            "{$property->title} was not approved. Reason: {$data['reason']}",
            'property_rejected'
        );

        return back()->with('status', "Property \"{$property->title}\" rejected.");
    }
}
