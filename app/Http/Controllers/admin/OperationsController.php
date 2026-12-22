<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use App\Models\Entity\Branch;
use App\Models\Entity\MaintenanceRequest;
use Illuminate\Http\Request;

class OperationsController extends Controller
{   //application oversight
    public function applications(Request $request)
    {
        $statusFilter = $request->input('status');
        $branchFilter = $request->input('branch_id');
        $search       = $request->input('q');

        $applications = Application::query()
            ->with(['property.branch', 'client.user', 'reviewer'])
            ->when($statusFilter, fn($q, $s) => $q->where('status', $s))
            ->when($branchFilter, fn($q, $b) =>
                $q->whereHas('property', fn($p) => $p->where('branch_id', $b))
            )
            ->when($search, function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->whereHas('property', fn($p) => $p->where('title', 'like', "%{$search}%"))
                      ->orWhereHas('client.user', fn($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('submitted_at')
            ->paginate(15)
            ->withQueryString();

        $branches = Branch::orderBy('name')->get();

        $stats = [
            'total'    => Application::count(),
            'pending'  => Application::where('status', 'pending')->count(),
            'approved' => Application::where('status', 'approved')->count(),
            'rejected' => Application::where('status', 'rejected')->count(),
        ];

        return view('admin.operations.applications', compact(
            'applications', 'branches', 'stats', 'statusFilter', 'branchFilter', 'search'
        ));
    }

    // Shows application
    public function showApplication(Application $application)
    {
        $application->load([
            'property.branch',
            'property.owner.user',
            'client.user',
            'reviewer',
        ]);

        return view('admin.operations.show', [
            'operationType' => 'application',
            'record'        => $application,
            'title'         => 'Application #' . $application->id,
            'description'   => 'Review application details, client profile, and current status.',
            'backUrl'       => route('admin.operations.applications'),
            'backLabel'     => 'Back to applications',
        ]);
    }

    //Maintenance Oversight 
    public function maintenance(Request $request)
    {
        $statusFilter   = $request->input('status');
        $priorityFilter = $request->input('priority');
        $branchFilter   = $request->input('branch_id');
        $search         = $request->input('q');

        $requests = MaintenanceRequest::query()
            ->with(['property.branch', 'property.owner.user', 'reporter', 'assignedStaff.user'])
            ->when($statusFilter,   fn ($q, $s) => $q->where('status', $s))
            ->when($priorityFilter, fn ($q, $p) => $q->where('priority', $p))
            ->when($branchFilter, fn ($q, $b) =>
                $q->whereHas('property', fn ($p) => $p->where('branch_id', $b))
            )
            ->when($search, function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%")
                      ->orWhereHas('property', fn ($p) => $p->where('title', 'like', "%{$search}%"))
                      ->orWhereHas('property.owner.user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('reported_at')
            ->paginate(15)
            ->withQueryString();

        $branches = Branch::orderBy('name')->get();

        // Headline stats (system-wide, unaffected by filters)
        $stats = [
            'total'     => MaintenanceRequest::count(),
            'open'      => MaintenanceRequest::where('status', 'open')->count(),
            'resolved'  => MaintenanceRequest::where('status', 'resolved')->count(),
            'urgent'    => MaintenanceRequest::where('priority', 'urgent')->where('status', 'open')->count(),
        ];

        // Per-branch breakdown (shown as small sub-cards on the page)
        $branchStats = Branch::query()
            ->orderBy('name')
            ->get()
            ->map(function ($branch) {
                $base = MaintenanceRequest::whereHas('property', fn ($p) => $p->where('branch_id', $branch->id));
                return [
                    'branch'   => $branch,
                    'total'    => (clone $base)->count(),
                    'open'     => (clone $base)->where('status', 'open')->count(),
                    'resolved' => (clone $base)->where('status', 'resolved')->count(),
                ];
            });

        return view('admin.operations.maintenance', compact(
            'requests', 'branches', 'stats', 'branchStats',
            'statusFilter', 'priorityFilter', 'branchFilter', 'search'
        ));
    }

    // Shows the maintenance
    public function showMaintenance(MaintenanceRequest $maintenance)
    {
        $maintenance->load([
            'property.branch',
            'property.owner.user',
            'reporter',
            'assignedStaff.user',
            'lease.client.user',
        ]);

        // Audit trail for this request
        $auditLogs = \App\Models\Entity\AuditLog::query()
            ->where('entity_type', 'MaintenanceRequest')
            ->where('entity_id', $maintenance->id)
            ->with('actor')
            ->orderByDesc('created_at')
            ->take(30)
            ->get();

        return view('admin.operations.show', [
            'operationType' => 'maintenance',
            'record'        => $maintenance,
            'auditLogs'     => $auditLogs,
            'title'         => 'Maintenance #' . $maintenance->id,
            'description'   => 'Review maintenance request details, property, staff assignment, and activity.',
            'backUrl'       => route('admin.operations.maintenance'),
            'backLabel'     => 'Back to maintenance',
        ]);
    }

    //Stubs
    public function viewings()   { return view('admin.operations.viewings'); }
    public function leases()     { return view('admin.operations.leases'); }
    public function payments()   { return view('admin.operations.payments'); }
    public function reports()    { return view('admin.operations.reports'); }
}