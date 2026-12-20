<?php

namespace App\Http\Controllers\BranchManager;

use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OperationsController extends Controller
{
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
    //stubs
    public function viewings()   { return view('branch-manager.operations.viewings'); }
    public function leases()     { return view('branch-manager.operations.leases'); }
    public function payments()   { return view('branch-manager.operations.payments'); }
    public function maintenance(){ return view('branch-manager.operations.maintenance'); }
    public function reports()    { return view('branch-manager.operations.reports'); }
}