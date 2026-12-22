<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Entity\AuditLog;
use App\Models\Entity\MaintenanceRequest;
use App\Models\Entity\Property;
use App\Models\Entity\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MaintenanceController extends Controller
{
    // paginated list of maintenance requests in the staff member's branch
    public function index(Request $request)
    {
        $staff = $this->resolveStaff();

        $requests = MaintenanceRequest::query()
            ->with(['property.owner.user', 'reporter', 'assignedStaff.user', 'lease'])
            // scope to properties in the staff's branch only
            ->whereHas('property', fn ($q) => $q->where('branch_id', $staff->user->branch_id))
            // search title, description, or the property title
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('property', fn ($p) => $p->where('title', 'like', "%{$search}%"));
                });
            })
            // filter by status (open / resolved)
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            // filter by priority (low / medium / high / urgent)
            ->when($request->input('priority'), fn ($q, $priority) => $q->where('priority', $priority))
            ->orderByDesc('reported_at')
            ->paginate(15)
            ->withQueryString();

        return view('staff.maintenance.index', compact('requests'));
    }

    // show the create form for a new maintenance request
    public function create(Request $request)
    {
        $staff = $this->resolveStaff();

        // properties in this staff member's branch — that is what they can file issues against
        $properties = Property::query()
            ->where('branch_id', $staff->user->branch_id)
            ->with('owner.user')
            ->orderBy('title')
            ->get();

        // staff in the same branch, for the optional "assign to" dropdown
        $staffMembers = Staff::query()
            ->whereHas('user', fn ($q) => $q->where('branch_id', $staff->user->branch_id))
            ->with('user')
            ->get();

        // optional pre-selection when opened from a support ticket or property page
        $selectedPropertyId = $request->query('property_id');

        return view('staff.maintenance.create', compact('properties', 'staffMembers', 'selectedPropertyId'));
    }

    // save the new maintenance request
    public function store(Request $request)
    {
        $staff = $this->resolveStaff();

        $data = $request->validate([
            'property_id' => ['required', 'exists:properties,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'assigned_staff_id' => ['nullable', 'exists:staff,id'],
        ]);

        // guard: the property must be inside the staff member's branch
        $property = Property::findOrFail($data['property_id']);
        abort_if($property->branch_id !== $staff->user->branch_id, 403, 'Property is not in your branch.');

        $maintenance = DB::transaction(function () use ($data, $staff, $property) {
            $maintenance = MaintenanceRequest::create([
                'property_id' => $property->id,
                'reported_by' => Auth::id(),                       // users.id
                'assigned_staff_id' => $data['assigned_staff_id'] ?? $staff->id, // staff.id
                'lease_id' => null,
                'title' => $data['title'],
                'description' => $data['description'],
                'priority' => $data['priority'],
                'status' => 'open',
                'reported_at' => now(),
            ]);

            // audit log: staff created a maintenance request on a property
            AuditLog::create([
                'actor_id' => Auth::id(),
                'action' => 'CREATE_MAINTENANCE_REQUEST',
                'entity_type' => 'MaintenanceRequest',
                'entity_id' => $maintenance->id,
                'description' => "Created maintenance request #{$maintenance->id} for property {$property->title} (owner: {$property->owner->user->name}).",
                'ip_address' => request()->ip(),
            ]);

            return $maintenance;
        });

        $maintenance->load(['property.owner.user', 'assignedStaff.user']);
        $this->notifyUsers([
            $maintenance->property?->owner?->user,
            $maintenance->assignedStaff?->user,
        ],
            'New maintenance request',
            "Maintenance request #{$maintenance->id}: {$maintenance->title}",
            'maintenance_created'
        );

        return redirect()
            ->route('staff.maintenance.show', $maintenance)
            ->with('status', "Maintenance request #{$maintenance->id} created. It is now visible to the property owner ({$property->owner->user->name}).");
    }

    // show a single maintenance request
    public function show(MaintenanceRequest $maintenance)
    {
        $staff = $this->resolveStaff();

        // guard: only staff whose branch owns the property can view
        abort_unless(
            $maintenance->property && $maintenance->property->branch_id === $staff->user->branch_id,
            403
        );

        $maintenance->load([
            'property.branch',
            'property.owner.user',
            'reporter',
            'assignedStaff.user',
            'lease.client.user',
        ]);

        // recent audit trail for this request (so staff can see what happened)
        $auditLogs = AuditLog::query()
            ->where('entity_type', 'MaintenanceRequest')
            ->where('entity_id', $maintenance->id)
            ->with('actor')
            ->orderByDesc('created_at')
            ->take(20)
            ->get();

        return view('staff.maintenance.show', compact('maintenance', 'auditLogs'));
    }

    // mark the request as resolved with resolution notes
    public function resolve(Request $request, MaintenanceRequest $maintenance)
    {
        $staff = $this->resolveStaff();
        abort_unless($maintenance->property && $maintenance->property->branch_id === $staff->user->branch_id, 403);

        $data = $request->validate([
            'resolution_notes' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($maintenance, $data) {
            $maintenance->update([
                'status' => 'resolved',
                'resolved_at' => now(),
                'resolution_notes' => $data['resolution_notes'],
            ]);

            // audit log: request marked resolved
            AuditLog::create([
                'actor_id' => Auth::id(),
                'action' => 'RESOLVE_MAINTENANCE_REQUEST',
                'entity_type' => 'MaintenanceRequest',
                'entity_id' => $maintenance->id,
                'description' => "Marked maintenance request #{$maintenance->id} as resolved.",
                'details' => json_encode(['resolution_notes' => $data['resolution_notes']]),
                'ip_address' => request()->ip(),
            ]);
        });

        $maintenance->loadMissing([
            'property.owner.user',
            'reporter',
            'lease.client.user',
            'assignedStaff.user',
        ]);
        $this->notifyUsers(
            [
                $maintenance->property?->owner?->user,
                $maintenance->reporter,
                $maintenance->lease?->client?->user,
                $maintenance->assignedStaff?->user,
            ],
            'Maintenance request resolved',
            "Maintenance request #{$maintenance->id} ({$maintenance->title}) was resolved.",
            'maintenance_resolved'
        );

        return back()->with('status', 'Maintenance request marked as resolved.');
    }

    // reopen a resolved request
    public function reopen(MaintenanceRequest $maintenance)
    {
        $staff = $this->resolveStaff();
        abort_unless($maintenance->property && $maintenance->property->branch_id === $staff->user->branch_id, 403);

        DB::transaction(function () use ($maintenance) {
            $maintenance->update([
                'status' => 'open',
                'resolved_at' => null,
                'resolution_notes' => null,
            ]);

            // audit log: request reopened
            AuditLog::create([
                'actor_id' => Auth::id(),
                'action' => 'REOPEN_MAINTENANCE_REQUEST',
                'entity_type' => 'MaintenanceRequest',
                'entity_id' => $maintenance->id,
                'description' => "Reopened maintenance request #{$maintenance->id}.",
                'ip_address' => request()->ip(),
            ]);
        });

        $maintenance->loadMissing([
            'property.owner.user',
            'reporter',
            'lease.client.user',
            'assignedStaff.user',
        ]);
        $this->notifyUsers(
            [
                $maintenance->property?->owner?->user,
                $maintenance->reporter,
                $maintenance->lease?->client?->user,
                $maintenance->assignedStaff?->user,
            ],
            'Maintenance request reopened',
            "Maintenance request #{$maintenance->id} ({$maintenance->title}) was reopened.",
            'maintenance_reopened'
        );

        return back()->with('status', 'Maintenance request reopened.');
    }

    // resolve the Staff profile for the authenticated user (abort if missing)
    private function resolveStaff(): Staff
    {
        $staff = Staff::where('user_id', Auth::id())->first();

        abort_if(! $staff, 403, 'Staff profile not found for this account.');

        return $staff;
    }
}
