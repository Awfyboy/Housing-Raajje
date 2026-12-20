<?php

namespace App\Http\Controllers\Receptionist;

use App\Models\SupportTicket;
use App\Http\Controllers\Controller;
use App\Models\Entity\Client;
use App\Models\Entity\Owner;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $branchId = Auth::user()->branch_id;

        if (!$branchId) {
            abort(403, 'You are not assigned to a branch.');
        }

        // 1. Directory Contacts 
        $totalClients = Client::whereHas('applications.property', fn($q) => $q->where('branch_id', $branchId))->count();
        $totalOwners = Owner::whereHas('properties', fn($q) => $q->where('branch_id', $branchId))->count();
        $directoryContacts = $totalClients + $totalOwners;

        // 2. Viewings (wip)
        $totalViewings = 0;
        $completedViewings = 0;

        // 3. Appointments (wip)
        $appointments = 0;
        $confirmedAppointments = 0;

        // 4. Inquiries
        $newInquiries = SupportTicket::where('branch_id', $branchId)
            ->where('status', SupportTicket::STATUS_OPEN)
            ->count();

        $pendingInquiries = SupportTicket::where('branch_id', $branchId)
            ->whereIn('status', [
                SupportTicket::STATUS_OPEN,
                SupportTicket::STATUS_IN_PROGRESS,
                SupportTicket::STATUS_ESCALATED,
            ])
            ->count();

        return view('receptionist.dashboard', compact(
            'directoryContacts', 'totalClients', 'totalOwners',
            'totalViewings', 'completedViewings',
            'appointments', 'confirmedAppointments',
            'newInquiries', 'pendingInquiries'
        ));
    }
}