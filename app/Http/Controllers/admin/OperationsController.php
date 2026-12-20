<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use App\Models\Entity\Branch;
use Illuminate\Http\Request;

class OperationsController extends Controller
{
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

    //Stubs
    public function viewings()   { return view('admin.operations.viewings'); }
    public function leases()     { return view('admin.operations.leases'); }
    public function payments()   { return view('admin.operations.payments'); }
    public function maintenance(){ return view('admin.operations.maintenance'); }
    public function reports()    { return view('admin.operations.reports'); }
}