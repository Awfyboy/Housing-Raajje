<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Staff;
use App\Models\Entity\Viewing;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $branchId = auth()->user()->branch_id;

        $appointments = Viewing::query()
            ->with(['application.client', 'application.property', 'staff.user'])
            // only viewings of properties in the receptionist's own branch
            ->when($branchId,
                fn ($q) => $q->whereHas('application.property', fn ($p) => $p->where('branch_id', $branchId)),
                fn ($q) => $q->whereRaw('1 = 0'))
            // filter by a single day
            ->when($request->input('date'), fn ($q, $date) => $q->whereDate('scheduled_at', $date))
            // filter by the staff member attending
            ->when($request->filled('staff'), function ($query) use ($request) {
                if ($request->input('staff') === 'unassigned') {
                    return $query->whereNull('staff_id');
                }

                return $query->where('staff_id', $request->input('staff'));
            })
            // filter by viewing status
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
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
                $note = $busy->scheduled_at->format('h:i A').' · '.$busy->application->property->title;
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
                'status' => Viewing::STATUS_CONFIRMED,
                'notes' => $data['notes'] ?? null,
            ]);

            // Audit Log: appointment scheduled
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

        $viewing->load(['application.client.user', 'application.property.owner.user', 'staff.user']);
        $this->notifyUsers(
            [
                $viewing->application?->client?->user,
                $viewing->application?->property?->owner?->user,
                $viewing->staff?->user,
            ],
            'Viewing scheduled',
            "A viewing for {$viewing->application?->property?->title} is scheduled for {$start->format('d M Y, h:i A')}.",
            'viewing_scheduled'
        );

        return redirect()->route('receptionist.appointments.index')
            ->with('status', 'Appointment scheduled for '.$start->format('d M Y, h:i A').'.');
    }

    // show form for editing or rescheduling an appointment
    public function edit(Viewing $viewing)
    {
        $this->authorizeAppointment($viewing);

        return view('receptionist.appointments.edit', [
            'viewing' => $viewing,
            'staffMembers' => $this->branchStaff(auth()->user()->branch_id)->get()->sortBy('user.name'),
        ]);
    }

    // update the staff member or time of an existing appointment
    public function update(Request $request, Viewing $viewing)
    {
        $this->authorizeAppointment($viewing);
        $viewing->loadMissing(['application.client.user', 'application.property.owner.user', 'staff.user']);
        $previousStaffUser = $viewing->staff?->user;

        $data = $request->validate([
            'staff_id' => ['required', 'integer'],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        // a staff member from another branch gets a 404
        $staff = $this->branchStaff(auth()->user()->branch_id)->findOrFail($data['staff_id']);
        $start = Carbon::parse($data['scheduled_at']);

        // the appointment being edited is ignored so it doesn't clash with itself
        if ($conflict = $this->findConflict($start, $staff, $viewing->application, $viewing->id)) {
            return back()->withInput()->withErrors(['scheduled_at' => $conflict]);
        }

        $viewing->fill([
            'staff_id' => $staff->id,
            'scheduled_at' => $start,
            'notes' => $data['notes'] ?? null,
            'status' => Viewing::STATUS_CONFIRMED,
        ]);

        // nothing changed, so nothing to save or log
        if (! $viewing->isDirty()) {
            return redirect()->route('receptionist.appointments.index')
                ->with('status', 'No changes were made.');
        }

        // audit log
        $labels = [
            'staff_id' => 'staff',
            'scheduled_at' => 'date/time',
            'notes' => 'notes',
            'status' => 'status',
        ];
        $changedFields = collect(array_keys($viewing->getDirty()))
            ->map(fn ($field) => $labels[$field])
            ->implode(', ');

        DB::transaction(function () use ($viewing, $changedFields) {
            $viewing->save();

            // Audit Log: appointment updated
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'UPDATE_APPOINTMENT',
                'entity_type' => 'Viewing',
                'entity_id' => $viewing->id,
                'description' => "Updated appointment #{$viewing->id} for client {$viewing->application->client->full_name} at {$viewing->application->property->title} (changed: {$changedFields}).",
                'ip_address' => request()->ip(),
            ]);
        });

        $viewing->load(['application.client.user', 'application.property.owner.user', 'staff.user']);
        $this->notifyUsers(
            [
                $viewing->application?->client?->user,
                $viewing->application?->property?->owner?->user,
                $viewing->staff?->user,
                $previousStaffUser,
            ],
            'Viewing updated',
            "The viewing for {$viewing->application?->property?->title} has been rescheduled or updated for {$start->format('d M Y, h:i A')}.",
            'viewing_updated'
        );

        return redirect()->route('receptionist.appointments.index')
            ->with('status', 'Appointment updated.');

    }

    // cancel an appointment
    public function cancel(Viewing $viewing)
    {
        $this->authorizeAppointment($viewing);

        DB::transaction(function () use ($viewing) {
            $viewing->update(['status' => Viewing::STATUS_CANCELLED]);

            // Audit Log: appointment cancelled
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'CANCEL_APPOINTMENT',
                'entity_type' => 'Viewing',
                'entity_id' => $viewing->id,
                'description' => "Cancelled appointment #{$viewing->id} for client {$viewing->application->client->full_name} at {$viewing->application->property->title} that was scheduled for {$viewing->scheduled_at->format('d M Y, h:i A')}.",
                'ip_address' => request()->ip(),
            ]);
        });

        $viewing->loadMissing(['application.client.user', 'application.property.owner.user', 'staff.user']);
        $this->notifyUsers(
            [
                $viewing->application?->client?->user,
                $viewing->application?->property?->owner?->user,
                $viewing->staff?->user,
            ],
            'Viewing cancelled',
            "The viewing for {$viewing->application?->property?->title} on {$viewing->scheduled_at->format('d M Y, h:i A')} was cancelled.",
            'viewing_cancelled'
        );

        return redirect()->route('receptionist.appointments.index')
            ->with('status', 'Appointment cancelled.');
    }

    private function branchApplications($branchId)
    {
        return Application::query()
            ->with(['client', 'property'])
            ->whereIn('status', [
                Application::STATUS_PENDING,
                Application::STATUS_UNDER_REVIEW,
                Application::STATUS_APPROVED,
            ])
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

    // an appointment can only be edited by a receptionist of the same branch as the property being viewed
    private function authorizeAppointment(Viewing $viewing): void
    {
        $branchId = auth()->user()->branch_id;
        $viewing->loadMissing(['application.client', 'application.property']);

        // another branch (or a receptionist with no branch) gets a 404
        abort_unless($branchId && (int) $viewing->application->property->branch_id === (int) $branchId, 404);

        abort_unless(
            in_array($viewing->status, [Viewing::STATUS_SCHEDULED, Viewing::STATUS_CONFIRMED]),
            403,
            'Only scheduled or confirmed appointments can be changed.'
        );
    }
}
