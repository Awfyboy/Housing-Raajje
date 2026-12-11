<?php

namespace App\Http\Controllers\BranchManager;

use App\Http\Controllers\Controller;
use App\Enums\UserRoles;
use App\Models\Entity\Application;
use App\Models\Entity\Property;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $branchId = $user->branch_id;

        if (!$branchId) {
            abort(403, 'You are not assigned to a branch.');
        }

        // 1. Total staff in this branch (Staff + Receptionists only)
        $totalStaff = User::where('branch_id', $branchId)
            ->whereIn('role', [UserRoles::STAFF, UserRoles::RECEPTIONIST])
            ->where('status', 'active')
            ->count();

        // 2. Applications for properties in this branch
        $applicationQuery = Application::whereHas('property', function ($q) use ($branchId) {
            $q->where('branch_id', $branchId);
        });

        $totalApplications = (clone $applicationQuery)->count();
        $pendingApplications = (clone $applicationQuery)
            ->where('status', Application::STATUS_PENDING)
            ->count();
        $approvedThisWeek = (clone $applicationQuery)
            ->where('status', Application::STATUS_APPROVED)
            ->where('reviewed_at', '>=', now()->startOfWeek())
            ->count();

        // 3. Leases (wip)
        $activeLeases = 0;
        $expiringSoon = 0;
        $newLeasesThisMonth = 0;

        // 4. Payments (wip)
        $collectedThisMonth = 0;
        $outstanding = 0;

        return view('branch-manager.dashboard', compact(
            'totalStaff',
            'totalApplications',
            'pendingApplications',
            'approvedThisWeek',
            'activeLeases',
            'expiringSoon',
            'newLeasesThisMonth',
            'collectedThisMonth',
            'outstanding'
        ));
    }
}