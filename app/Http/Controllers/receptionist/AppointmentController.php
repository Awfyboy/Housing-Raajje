<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Entity\Staff;
use App\Models\Entity\Viewing;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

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

        // staff of the receptionist's branch
        $staffMembers = $branchId
            ? Staff::with('user')
                ->whereHas('user', fn ($q) => $q->where('branch_id', $branchId))
                ->get()
                ->sortBy('user.name')
            : collect();

        // staff availability: the time being checked, defaults to the next full hour
        $checkAt = $request->filled('check_at')
            ? rescue(fn () => Carbon::parse($request->input('check_at')), null)
            : null;
        $checkAt ??= now()->addHour()->startOfHour();

        // viewings that overlap the checked time, one per busy staff member
        $busyViewings = Viewing::query()
            ->with('application.property')
            ->active()
            ->overlapping($checkAt)
            ->whereIn('staff_id', $staffMembers->pluck('id'))
            ->get()
            ->keyBy('staff_id');

        // availability is derived: employment status first, then any overlapping viewing
        $availability = $staffMembers->map(function ($staff) use ($busyViewings) {
            $busy = $busyViewings->get($staff->id);

            if ($staff->employment_status !== Staff::STATUS_ACTIVE) {
                $state = 'unavailable';
                $note = ucfirst(str_replace('_', ' ', $staff->employment_status));
            } elseif ($busy) {
                $state = 'busy';
                $note = $busy->scheduled_at->format('h:i A') . ' · ' . $busy->application->property->title;
            } else {
                $state = 'available';
                $note = null;
            }

            return ['staff' => $staff, 'state' => $state, 'note' => $note];
        });

        return view('receptionist.appointments.index', compact('appointments', 'staffMembers', 'availability', 'checkAt'));
    }
}