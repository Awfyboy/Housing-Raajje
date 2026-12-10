<?php

namespace App\Http\Controllers\BranchManager;

use App\Http\Controllers\Controller;
use App\Enums\UserRoles;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $branchId = Auth::user()->branch_id;

        if (!$branchId) {
            abort(403, 'You are not assigned to a branch.');
        }

        $search = $request->input('search');
        $roleFilter = $request->input('role');

        $staff = User::query()
            ->with(['staffProfile', 'receptionist'])
            ->where('branch_id', $branchId) // Only this branch
            ->whereIn('role', [UserRoles::STAFF, UserRoles::RECEPTIONIST])
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($roleFilter, function ($query, $roleFilter) {
                return $query->where('role', $roleFilter);
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('branch-manager.staff.index', compact('staff', 'search', 'roleFilter'));
    }

    public function show(User $staff)
    {
        // Security check: Ensure this staff member belongs to the manager's branch
        if ($staff->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized action. This staff member is not in your branch.');
        }

        // Ensure we are only viewing staff/receptionists, not other managers or admins
        if (!in_array($staff->role, [UserRoles::STAFF, UserRoles::RECEPTIONIST])) {
            abort(403, 'This user is not a staff member.');
        }

        $staff->load(['staffProfile', 'receptionist']);

        // Stubs for workload indicators (to be wired up when Viewings/Leases are built)
        $viewingsCount = 0;
        $leasesCount = 0;
        $applicationsReviewed = 0;

        return view('branch-manager.staff.show', compact(
            'staff', 'viewingsCount', 'leasesCount', 'applicationsReviewed'
        ));
    }
}