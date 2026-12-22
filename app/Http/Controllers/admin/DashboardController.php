<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRoles;
use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Branch;
use App\Models\Entity\Lease;
use App\Models\Entity\MaintenanceRequest;
use App\Models\Entity\Payment;
use App\Models\Entity\Property;
use App\Models\Entity\PropertyRegistration;
use App\Models\Entity\Viewing;
use App\Models\SupportTicket;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        // counts
        $totalUsers = User::count();
        $totalProperties = Property::count();
        $totalStaff = User::where('role', UserRoles::STAFF)->count();
        $totalBranchManagers = User::where('role', UserRoles::BRANCH_MANAGER)->count();
        $totalReceptionists = User::where('role', UserRoles::RECEPTIONIST)->count();
        $totalBranches = Branch::count();

        // count by role, not profile
        $totalClients = User::where('role', UserRoles::CLIENT)->count();
        $totalOwners = User::where('role', UserRoles::PROPERTY_OWNER)->count();

        // recent activity
        $recentActivity = AuditLog::with('actor')
            ->latest()
            ->take(5)
            ->get();

        // pending requests
        $pendingRequestsCount = User::where('admin_request_status', 'pending')->count();

        $pendingApplications = Application::query()
            ->whereIn('status', [Application::STATUS_PENDING, Application::STATUS_UNDER_REVIEW])
            ->count();
        $totalApplications = Application::count();
        $activeLeases = Lease::query()
            ->where('status', Lease::STATUS_ACTIVE)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->count();
        $leasesExpiringSoon = Lease::query()
            ->where('status', Lease::STATUS_ACTIVE)
            ->whereDate('start_date', '<=', today())
            ->whereBetween('end_date', [today(), today()->addDays(30)])
            ->count();
        $paymentsAwaitingVerification = Payment::query()
            ->where('status', Payment::STATUS_PENDING)
            ->whereNotNull('transaction_reference')
            ->count();
        $outstandingPayments = (float) Payment::query()
            ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_OVERDUE])
            ->sum('amount');
        $openMaintenance = MaintenanceRequest::query()
            ->whereIn('status', [MaintenanceRequest::STATUS_OPEN, MaintenanceRequest::STATUS_IN_PROGRESS])
            ->count();
        $urgentMaintenance = MaintenanceRequest::query()
            ->where('priority', MaintenanceRequest::PRIORITY_URGENT)
            ->whereIn('status', [MaintenanceRequest::STATUS_OPEN, MaintenanceRequest::STATUS_IN_PROGRESS])
            ->count();
        $openSupportTickets = SupportTicket::query()
            ->whereIn('status', [
                SupportTicket::STATUS_OPEN,
                SupportTicket::STATUS_IN_PROGRESS,
                SupportTicket::STATUS_ESCALATED,
            ])
            ->count();
        $upcomingViewings = Viewing::query()
            ->whereIn('status', [Viewing::STATUS_SCHEDULED, Viewing::STATUS_CONFIRMED])
            ->where('scheduled_at', '>=', now())
            ->count();
        $viewingsToday = Viewing::query()
            ->whereIn('status', [Viewing::STATUS_SCHEDULED, Viewing::STATUS_CONFIRMED])
            ->whereDate('scheduled_at', today())
            ->count();
        $pendingPropertyRegistrations = PropertyRegistration::query()
            ->where('status', PropertyRegistration::STATUS_PENDING)
            ->count();

        return view('admin.dashboard', compact(
            'totalUsers',
            'totalProperties',
            'totalStaff',
            'totalBranchManagers',
            'totalReceptionists',
            'totalBranches',
            'totalClients',
            'totalOwners',
            'recentActivity',
            'pendingRequestsCount',
            'pendingApplications',
            'totalApplications',
            'activeLeases',
            'leasesExpiringSoon',
            'paymentsAwaitingVerification',
            'outstandingPayments',
            'openMaintenance',
            'urgentMaintenance',
            'openSupportTickets',
            'upcomingViewings',
            'viewingsToday',
            'pendingPropertyRegistrations',
        ));
    }
}
