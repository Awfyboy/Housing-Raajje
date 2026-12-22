<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use App\Models\Entity\Client;
use App\Models\Entity\Lease;
use App\Models\Entity\MaintenanceRequest;
use App\Models\Entity\Payment;
use App\Models\Entity\Property;
use App\Models\Entity\PropertyRegistration;
use App\Models\Entity\Viewing;
use App\Models\SupportTicket;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $branchId = $user->branch_id;

        if (! $branchId) {
            abort(403, 'You are not assigned to a branch.');
        }

        $branchProperties = Property::query()->where('branch_id', $branchId);
        $myProperties = (clone $branchProperties)->count();
        $availableProperties = (clone $branchProperties)
            ->where('status', Property::STATUS_AVAILABLE)
            ->count();

        $staffId = $user->staffProfile?->id;
        $assignedViewings = $staffId
            ? Viewing::query()
                ->where('staff_id', $staffId)
                ->whereHas('application.property', fn ($query) => $query->where('branch_id', $branchId))
            : null;
        $myViewings = $assignedViewings
            ? (clone $assignedViewings)
                ->whereIn('status', [Viewing::STATUS_SCHEDULED, Viewing::STATUS_CONFIRMED])
                ->where('scheduled_at', '>=', now())
                ->count()
            : 0;
        $viewingsToday = $assignedViewings
            ? (clone $assignedViewings)
                ->whereIn('status', [Viewing::STATUS_SCHEDULED, Viewing::STATUS_CONFIRMED])
                ->whereDate('scheduled_at', today())
                ->count()
            : 0;
        $pendingConfirmations = $assignedViewings
            ? (clone $assignedViewings)
                ->where('status', Viewing::STATUS_SCHEDULED)
                ->where('scheduled_at', '>=', now())
                ->count()
            : 0;

        $myClients = Client::query()->whereHas('applications.property', function ($query) use ($branchId) {
            $query->where('branch_id', $branchId);
        })->count();

        $activeApplications = Application::query()
            ->whereHas('property', fn ($query) => $query->where('branch_id', $branchId))
            ->whereIn('status', [Application::STATUS_PENDING, Application::STATUS_UNDER_REVIEW])
            ->count();

        $branchLeases = Lease::query()
            ->whereHas('property', fn ($query) => $query->where('branch_id', $branchId));
        $activeLeases = (clone $branchLeases)
            ->where('status', Lease::STATUS_ACTIVE)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today());
        $myLeases = (clone $activeLeases)->count();
        $expiringSoon = (clone $activeLeases)
            ->whereBetween('end_date', [today(), today()->addDays(30)])
            ->count();
        $leasesAwaitingSignatures = (clone $branchLeases)
            ->where('status', Lease::STATUS_PENDING_SIGNATURE)
            ->count();

        $branchMaintenance = MaintenanceRequest::query()
            ->whereHas('property', fn ($query) => $query->where('branch_id', $branchId))
            ->whereIn('status', [MaintenanceRequest::STATUS_OPEN, MaintenanceRequest::STATUS_IN_PROGRESS]);
        $openMaintenance = (clone $branchMaintenance)->count();
        $urgentMaintenance = (clone $branchMaintenance)
            ->where('priority', MaintenanceRequest::PRIORITY_URGENT)
            ->count();

        $paymentsAwaitingVerification = Payment::query()
            ->whereHas('lease.property', fn ($query) => $query->where('branch_id', $branchId))
            ->where('status', Payment::STATUS_PENDING)
            ->whereNotNull('transaction_reference')
            ->count();

        $pendingRegistrations = PropertyRegistration::query()
            ->whereHas('property', fn ($query) => $query->where('branch_id', $branchId))
            ->where('status', PropertyRegistration::STATUS_PENDING)
            ->count();

        $mySupportTickets = SupportTicket::query()
            ->where('assigned_to', $user->id)
            ->whereIn('status', [
                SupportTicket::STATUS_OPEN,
                SupportTicket::STATUS_IN_PROGRESS,
                SupportTicket::STATUS_ESCALATED,
            ])
            ->count();

        return view('staff.dashboard', compact(
            'myProperties',
            'availableProperties',
            'myViewings',
            'viewingsToday',
            'pendingConfirmations',
            'myClients',
            'activeApplications',
            'myLeases',
            'expiringSoon',
            'leasesAwaitingSignatures',
            'openMaintenance',
            'urgentMaintenance',
            'paymentsAwaitingVerification',
            'pendingRegistrations',
            'mySupportTickets',
        ));
    }
}
