<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Entity\Staff;
use App\Models\Entity\Viewing;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function index (Request $request)
    {
        $branchId = auth()->user()->branch_id;

        $appointments = Viewing::query()
            ->with(['application.client', 'application.property', 'staff.user'])
            // only viewings of properties in the receptionist's own branch
            ->when($branchId,
                fn ($q) => $q->whereHas('application.property', fn ($p) => $p->where('branch_id', $branchId)),
                fn ($q) => $q->whereRaw('1 = 0'))
            // filter by a single day
            ->when($request->input('date'), fn ($q, $date) =>
                $q->whereDate('scheduled_at', $date))
            // filter by the staff member attending
            ->when($request->input('staff'), fn ($q, $staffId) =>
                $q->where('staff_id', $staffId))
            // filter by viewing status
            ->when($request->input('status'), fn ($q, $status) =>
                $q->where('status', $status))
            // latest appointments first
            ->orderBy('scheduled_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        // staff of the receptionist's branch, used for the staff filter dropdown
        $staffMembers = $branchId
            ? Staff::with('user')
                ->whereHas('user', fn ($q) => $q->where('branch_id', $branchId))
                ->get()
                ->sortBy('user.name')
            : collect();

        return view('receptionist.appointments.index', compact('appointments', 'staffMembers'));
    }
}