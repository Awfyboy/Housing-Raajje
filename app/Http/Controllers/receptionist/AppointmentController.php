<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Entity\Staff;
use App\Models\Entity\Viewing;
use App\Models\Entity\Application;
use App\Models\Entity\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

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

    // show form for creating a new appointment
    public function create()
    {
        $branchId = auth()->user()->branch_id;

        return view('receptionist.appointments.create', [
            'applications' => $this->branchApplications($branchId)->get(),
            'staffMembers' => $this->branchStaff($branchId)->get()->sortBy('user.name'),
        ]);
    }

    // save a new appointment
    public function store(Request $request)
    {
        $branchId = auth()->user()->branch_id;

        $data = $request->validate([
            'application_id' => ['required', 'integer'],
            'staff_id' => ['required', 'integer'],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        // branch scoped lookups, an application or staff member from another branch gets a 404
        $application = $this->branchApplications($branchId)->findOrFail($data['application_id']);
        $staff = $this->branchStaff($branchId)->findOrFail($data['staff_id']);
        $start = Carbon::parse($data['scheduled_at']);

        // prevent conflicts so can't be double booked
        if ($conflict = $this->findConflict($start, $staff, $application)) {
            return back()->withInput()->withErrors(['scheduled_at' => $conflict]);
        }

        $viewing = DB::transaction(function () use ($application, $staff, $start, $data) {
            $viewing = Viewing::create([
                'application_id' => $application->id,
                'scheduled_by' => auth()->id(),
                'staff_id' => $staff->id,
                'scheduled_at' => $start,
                'status' => Viewing::STATUS_SCHEDULED,
                'notes' => $data['notes'] ?? null,
            ]);

            //Audit Log: appointment scheduled
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'CREATE_APPOINTMENT',
                'entity_type' => 'Viewing',
                'entity_id' => $viewing->id,
                'description' => "Scheduled appointment for client {$application->client->full_name} at {$application->property->title} with staff {$staff->user->name} on {$start->format('d M Y, h:i A')}.",
                'ip_address' => request()->ip(),
            ]);

            return $viewing;
        });

        return redirect()->route('receptionist.appointments.index')
            ->with('status', 'Appointment scheduled for ' . $start->format('d M Y, h:i A') . '.');
    }

    private function branchApplications($branchId)
    {
        return Application::query()
            ->with(['client', 'property'])
            ->whereIn('status', [Application::STATUS_PENDING, Application::STATUS_UNDER_REVIEW])
            ->when($branchId,
                fn ($q) => $q->whereHas('property', fn ($p) => $p->where('branch_id', $branchId)),
                fn ($q) => $q->whereRaw('1 = 0'));
    }

    // active staff members of the receptionist's branch
    private function branchStaff($branchId)
    {
        return Staff::query()
            ->with('user')
            ->where('employment_status', Staff::STATUS_ACTIVE)
            ->when($branchId,
                fn ($q) => $q->whereHas('user', fn ($u) => $u->where('branch_id', $branchId)),
                fn ($q) => $q->whereRaw('1 = 0'));
    }

    // check if a new appointment would conflict with an existing one
    private function findConflict(Carbon $start, Staff $staff, Application $application, ?int $ignoreViewingId = null): ?string
    {
        $overlapping = fn () => Viewing::active()
            ->overlapping($start)
            ->when($ignoreViewingId, fn ($q, $id) => $q->where('id', '!=', $id));

        if ($overlapping()->where('staff_id', $staff->id)->exists()) {
            return "{$staff->user->name} already has an appointment around that time.";
        }

        if ($overlapping()->whereHas('application', fn ($q) => $q->where('client_id', $application->client_id))->exists()) {
            return 'This client already has an appointment around that time.';
        }

        if ($overlapping()->whereHas('application', fn ($q) => $q->where('property_id', $application->property_id))->exists()) {
            return 'This property already has a viewing booked around that time.';
        }

        return null;
    }
}