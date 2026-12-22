<?php

namespace App\Http\Controllers\BranchManager;

use App\Enums\UserRoles;
use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use App\Models\Entity\Client;
use App\Models\Entity\Lease;
use App\Models\Entity\MaintenanceRequest;
use App\Models\Entity\Owner;
use App\Models\Entity\Payment;
use App\Models\Entity\Property;
use App\Models\Entity\PropertyRegistration;
use App\Models\Entity\Viewing;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $branchId = $user->branch_id;

        if (! $branchId) {
            abort(403, 'You are not assigned to a branch.');
        }

        // 1. Total staff in this branch (Staff + Receptionists only)
        $totalStaff = User::where('branch_id', $branchId)
            ->whereIn('role', [UserRoles::STAFF, UserRoles::RECEPTIONIST])
            ->where('status', 'active')
            ->count();
        $totalClients = Client::query()
            ->whereHas('applications.property', fn ($query) => $query->where('branch_id', $branchId))
            ->count();
        $totalOwners = Owner::query()
            ->whereHas('properties', fn ($query) => $query->where('branch_id', $branchId))
            ->count();
        $branchProperties = Property::query()->where('branch_id', $branchId);
        $totalProperties = (clone $branchProperties)->count();
        $pendingRegistrations = PropertyRegistration::query()
            ->whereHas('property', fn ($query) => $query->where('branch_id', $branchId))
            ->where('status', PropertyRegistration::STATUS_PENDING)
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

        $leases = Lease::query()->whereHas('property', fn ($query) => $query->where('branch_id', $branchId));
        $leasesAwaitingSignatures = (clone $leases)
            ->where('status', Lease::STATUS_PENDING_SIGNATURE)
            ->count();
        $activeLeaseQuery = (clone $leases)
            ->where('status', Lease::STATUS_ACTIVE)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today());
        $activeLeases = (clone $activeLeaseQuery)->count();
        $expiringSoon = (clone $activeLeaseQuery)
            ->whereBetween('end_date', [today(), today()->addDays(30)])
            ->count();
        $newLeasesThisMonth = (clone $leases)
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        $branchPayments = Payment::query()
            ->whereHas('lease.property', fn ($query) => $query->where('branch_id', $branchId));
        $collectedThisMonth = (float) (clone $branchPayments)
            ->where('status', Payment::STATUS_PAID)
            ->where(function ($query): void {
                $query->whereBetween('paid_at', [now()->startOfMonth(), now()])
                    ->orWhere(function ($fallback): void {
                        $fallback->whereNull('paid_at')
                            ->whereBetween('due_date', [now()->startOfMonth()->toDateString(), today()->toDateString()]);
                    });
            })
            ->sum('amount');
        $outstanding = (float) (clone $branchPayments)
            ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_OVERDUE])
            ->sum('amount');
        $paymentsAwaitingVerification = (clone $branchPayments)
            ->where('status', Payment::STATUS_PENDING)
            ->whereNotNull('transaction_reference')
            ->count();

        $openMaintenance = MaintenanceRequest::query()
            ->whereHas('property', fn ($query) => $query->where('branch_id', $branchId))
            ->whereIn('status', [MaintenanceRequest::STATUS_OPEN, MaintenanceRequest::STATUS_IN_PROGRESS])
            ->count();
        $urgentMaintenance = MaintenanceRequest::query()
            ->whereHas('property', fn ($query) => $query->where('branch_id', $branchId))
            ->where('priority', MaintenanceRequest::PRIORITY_URGENT)
            ->whereIn('status', [MaintenanceRequest::STATUS_OPEN, MaintenanceRequest::STATUS_IN_PROGRESS])
            ->count();
        $completedViewings = Viewing::query()
            ->where('status', Viewing::STATUS_COMPLETED)
            ->whereHas('application.property', fn ($query) => $query->where('branch_id', $branchId));
        $upcomingViewings = Viewing::query()
            ->whereIn('status', [Viewing::STATUS_SCHEDULED, Viewing::STATUS_CONFIRMED])
            ->where('scheduled_at', '>=', now())
            ->whereHas('application.property', fn ($query) => $query->where('branch_id', $branchId));
        $upcomingViewingsCount = (clone $upcomingViewings)->count();
        $viewingsToday = (clone $upcomingViewings)->whereDate('scheduled_at', today())->count();
        $completedViewingsThisMonth = (clone $completedViewings)
            ->where(function ($query): void {
                $query->whereBetween('completed_at', [now()->startOfMonth(), now()])
                    ->orWhere(function ($fallback): void {
                        $fallback->whereNull('completed_at')
                            ->whereBetween('scheduled_at', [now()->startOfMonth(), now()]);
                    });
            })
            ->count();
        $occupiedProperties = (clone $branchProperties)->where('status', Property::STATUS_RENTED)->count();
        $occupancyRate = $totalProperties > 0 ? round($occupiedProperties / $totalProperties * 100) : 0;
        $openSupportTickets = SupportTicket::query()
            ->where('branch_id', $branchId)
            ->whereIn('status', [
                SupportTicket::STATUS_OPEN,
                SupportTicket::STATUS_IN_PROGRESS,
                SupportTicket::STATUS_ESCALATED,
            ])
            ->count();
        $urgentSupportTickets = SupportTicket::query()
            ->where('branch_id', $branchId)
            ->where('priority', SupportTicket::PRIORITY_URGENT)
            ->whereIn('status', [
                SupportTicket::STATUS_OPEN,
                SupportTicket::STATUS_IN_PROGRESS,
                SupportTicket::STATUS_ESCALATED,
            ])
            ->count();

        return view('branch-manager.dashboard', compact(
            'totalStaff',
            'totalClients',
            'totalOwners',
            'totalProperties',
            'pendingRegistrations',
            'totalApplications',
            'pendingApplications',
            'approvedThisWeek',
            'activeLeases',
            'leasesAwaitingSignatures',
            'expiringSoon',
            'newLeasesThisMonth',
            'collectedThisMonth',
            'outstanding',
            'paymentsAwaitingVerification',
            'openMaintenance',
            'urgentMaintenance',
            'upcomingViewingsCount',
            'viewingsToday',
            'completedViewingsThisMonth',
            'occupiedProperties',
            'occupancyRate',
            'openSupportTickets',
            'urgentSupportTickets',
        ));
    }
}
