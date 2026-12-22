<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Entity\Client;
use App\Models\Entity\Owner;
use App\Models\Entity\Property;
use App\Models\Entity\Viewing;
use App\Models\SupportTicket;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $branchId = Auth::user()->branch_id;

        if (! $branchId) {
            abort(403, 'You are not assigned to a branch.');
        }

        $totalClients = Client::query()
            ->whereHas('applications.property', fn ($query) => $query->where('branch_id', $branchId))
            ->count();
        $totalOwners = Owner::query()
            ->whereHas('properties', fn ($query) => $query->where('branch_id', $branchId))
            ->count();
        $directoryContacts = $totalClients + $totalOwners;

        $totalProperties = Property::query()->where('branch_id', $branchId)->count();

        $branchViewings = Viewing::query()
            ->whereHas('application.property', fn ($query) => $query->where('branch_id', $branchId));
        $activeAppointments = (clone $branchViewings)
            ->whereIn('status', [Viewing::STATUS_SCHEDULED, Viewing::STATUS_CONFIRMED])
            ->where('scheduled_at', '>=', now());
        $appointments = (clone $activeAppointments)->count();
        $confirmedAppointments = (clone $activeAppointments)
            ->where('status', Viewing::STATUS_CONFIRMED)
            ->count();
        $appointmentsToday = (clone $branchViewings)
            ->whereIn('status', [Viewing::STATUS_SCHEDULED, Viewing::STATUS_CONFIRMED])
            ->whereDate('scheduled_at', today())
            ->count();
        $totalViewings = (clone $branchViewings)->count();
        $completedViewings = (clone $branchViewings)
            ->where('status', Viewing::STATUS_COMPLETED)
            ->count();

        $newInquiries = SupportTicket::query()->where('branch_id', $branchId)
            ->where('status', SupportTicket::STATUS_OPEN)
            ->count();

        $pendingInquiries = SupportTicket::query()->where('branch_id', $branchId)
            ->whereIn('status', [
                SupportTicket::STATUS_OPEN,
                SupportTicket::STATUS_IN_PROGRESS,
                SupportTicket::STATUS_ESCALATED,
            ])
            ->count();
        $inquiriesToday = SupportTicket::query()
            ->where('branch_id', $branchId)
            ->whereDate('created_at', today())
            ->count();

        return view('receptionist.dashboard', compact(
            'directoryContacts',
            'totalClients',
            'totalOwners',
            'totalProperties',
            'totalViewings',
            'completedViewings',
            'appointments',
            'confirmedAppointments',
            'appointmentsToday',
            'newInquiries',
            'pendingInquiries',
            'inquiriesToday',
        ));
    }
}
