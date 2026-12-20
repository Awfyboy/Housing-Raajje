<?php

namespace App\Http\Controllers\BranchManager;

use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use App\Models\Entity\MaintenanceRequest;
use App\Models\Entity\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OperationsController extends Controller
{   // Application
    public function applications(Request $request)
    {
        $branchId = Auth::user()->branch_id;
        $statusFilter = $request->input('status');

        $applications = Application::query()
            ->with(['property', 'client.user', 'reviewer'])
            ->whereHas('property', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            })
            ->when($statusFilter, function ($query, $statusFilter) {
                return $query->where('status', $statusFilter);
            })
            ->latest('submitted_at')
            ->paginate(15)
            ->withQueryString();

        return view('branch-manager.operations.applications', compact('applications', 'statusFilter'));
    }

    public function showApplication(Application $application)
    {
        abort_unless(
            $application->property && $application->property->branch_id === Auth::user()->branch_id,
            403,
            'This application belongs to another branch.'
        );

        $application->load([
            'property.branch',
            'property.owner.user',
            'client.user',
            'reviewer',
        ]);

        return view('branch-manager.operations.show', [
            'operationType' => 'application',
            'record'        => $application,
            'title'         => 'Application #' . $application->id,
            'description'   => 'Review application details, client profile, and current status.',
            'backUrl'       => route('branch-manager.operations.applications'),
            'backLabel'     => 'Back to applications',
        ]);
    }

    // Maintenance Oversight 
    public function maintenance(Request $request)
    {
        $branchId       = Auth::user()->branch_id;
        $statusFilter   = $request->input('status');
        $priorityFilter = $request->input('priority');
        $search         = $request->input('q');

        // Base query scoped to this manager's branch
        $base = MaintenanceRequest::query()
            ->whereHas('property', fn ($p) => $p->where('branch_id', $branchId));

        $requests = (clone $base)
            ->with(['property', 'property.owner.user', 'reporter', 'assignedStaff.user'])
            ->when($statusFilter,   fn ($q, $s) => $q->where('status', $s))
            ->when($priorityFilter, fn ($q, $p) => $q->where('priority', $p))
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

        // Stats for this branch only
        $stats = [
            'total'    => (clone $base)->count(),
            'open'     => (clone $base)->where('status', 'open')->count(),
            'resolved' => (clone $base)->where('status', 'resolved')->count(),
            'urgent'   => (clone $base)->where('priority', 'urgent')->where('status', 'open')->count(),
        ];

        return view('branch-manager.operations.maintenance', compact(
            'requests', 'stats', 'statusFilter', 'priorityFilter', 'search'
        ));
    }

    // Shows the maintenance
    public function showMaintenance(MaintenanceRequest $maintenance)
    {
        abort_unless(
            $maintenance->property && $maintenance->property->branch_id === Auth::user()->branch_id,
            403,
            'This maintenance request belongs to another branch.'
        );

        $maintenance->load([
            'property.branch',
            'property.owner.user',
            'reporter',
            'assignedStaff.user',
            'lease.client.user',
        ]);
        // Audit trail for this request
        $auditLogs = AuditLog::query()
            ->where('entity_type', 'MaintenanceRequest')
            ->where('entity_id', $maintenance->id)
            ->with('actor')
            ->orderByDesc('created_at')
            ->take(30)
            ->get();

        return view('branch-manager.operations.show', [
            'operationType' => 'maintenance',
            'record'        => $maintenance,
            'auditLogs'     => $auditLogs,
            'eyebrow'       => 'Maintenance Oversight',
            'title'         => 'Maintenance #' . $maintenance->id,
            'description'   => 'Review maintenance request details, property, staff assignment, and activity.',
            'backUrl'       => route('branch-manager.operations.maintenance'),
            'backLabel'     => 'Back to maintenance',
        ]);
    }
    public function viewings()   { return view('branch-manager.operations.viewings'); }
    public function leases()     { return view('branch-manager.operations.leases'); }
    public function payments()   { return view('branch-manager.operations.payments'); }
    public function reports()    { return view('branch-manager.operations.reports'); }
}