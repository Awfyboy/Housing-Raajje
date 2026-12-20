@extends('receptionist.layouts.master')

@section('title', 'Appointments')

@push('styles')
<style>
    .filter-bar { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:18px; padding:14px 16px; border:1px solid var(--border); border-radius:var(--radius); background:var(--surface); box-shadow:var(--shadow); }
    .filter-bar input, .filter-bar select { height:38px; padding:0 12px; border:1px solid var(--border); border-radius:8px; background:var(--surface-input); color:var(--text-body); font-size:12px; }

    .table-wrap { overflow-x:auto; border:1px solid var(--border); border-radius:var(--radius); background:var(--surface); box-shadow:var(--shadow); }
    table.data-table { width:100%; border-collapse:collapse; font-size:13px; }
    table.data-table th { padding:12px 16px; background:var(--surface-soft); color:var(--text-muted); font-size:10px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; text-align:left; white-space:nowrap; border-bottom:1px solid var(--border); }
    table.data-table td { padding:14px 16px; border-bottom:1px solid var(--border); color:var(--text-body); vertical-align:middle; }
    table.data-table tr:last-child td { border-bottom:0; }
    table.data-table tr:hover td { background:var(--surface-soft); }

    .cell-title { color:var(--text-primary); font-weight:700; }
    .cell-sub   { color:var(--text-muted); font-size:11px; margin-top:2px; }
    .btn-sm { min-height:30px; padding:5px 10px; font-size:11px; border-radius:6px; }

    .empty-state { padding:48px 20px; text-align:center; color:var(--text-muted); }
    .empty-state .material-symbols-outlined { font-size:42px; opacity:.5; display:block; margin-bottom:8px; }

    .availability-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:10px; }
    .availability-item { padding:12px 14px; border:1px solid var(--border); border-radius:10px; background:var(--surface-soft); }
    .availability-item .cell-title { margin-bottom:6px; }
</style>
@endpush

@section('content')
    <div class="page-heading">
        <span class="eyebrow">Front Desk</span>
        <h1 class="page-title">Appointments</h1>
        <p class="page-description">
            @if (auth()->user()->branch)
                Scheduled viewings for properties in {{ auth()->user()->branch->name }}.
            @else
                You are not assigned to a branch yet, no appointments to view.
            @endif
        </p>
        <a href="{{ route('receptionist.appointments.create') }}" class="btn btn-primary btn-sm" style="margin-top: 12px;">+ Schedule Appointment</a>
    </div>

    @if (session('status'))
        <div style="padding: 1rem; margin-bottom: 1rem; border-radius: 0.5rem; font-size: 12px; background: #e5f5ec; color: #33825a; border: 1px solid #46a773;">
            ✅ {{ session('status') }}
        </div>
    @endif

    <div class="card" style="margin-bottom: 18px;">
        <div class="card-heading" style="flex-wrap: wrap;">
            <div>
                <h2 class="card-title">Staff Availability</h2>
                <p class="card-subtitle">
                    {{ $checkAt->format('d M Y, h:i A') }} – {{ $checkAt->copy()->addHour()->format('h:i A') }}
                </p>
            </div>

            <form method="GET" action="{{ route('receptionist.appointments.index') }}" style="display: flex; gap: 8px; flex-wrap: wrap;">
                <input type="datetime-local" name="check_at" value="{{ $checkAt->format('Y-m-d\TH:i') }}"
                       style="height: 38px; padding: 0 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--surface-input); color: var(--text-body); font-size: 12px;">
                <button type="submit" class="btn btn-primary btn-sm">Check</button>
            </form>
        </div>

        @if ($availability->isEmpty())
            <p class="cell-sub">No staff is assigned to your branch.</p>
        @else
            <div class="availability-grid">
                @foreach ($availability as $row)
                    @php
                        $statusClass = match ($row['state']) {
                            'available' => 'status-success',
                            'busy'      => 'status-warning',
                            default     => 'status-neutral',
                        };
                    @endphp
                    <div class="availability-item">
                        <div class="cell-title">{{ $row['staff']->user->name }}</div>
                        <span class="status {{ $statusClass }}">
                            <span class="status-dot"></span>{{ $row['state'] }}
                        </span>
                        @if ($row['note'])
                            <div class="cell-sub">{{ $row['note'] }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <form method="GET" action="{{ route('receptionist.appointments.index') }}" class="filter-bar">
        <input type="date" name="date" value="{{ request('date') }}">

        <select name="staff">
            <option value="">All staff</option>
            <option value="unassigned" @selected(request('staff') === 'unassigned')>Unassigned</option>
            @foreach ($staffMembers as $staff)
                <option value="{{ $staff->id }}" @selected((string) request('staff') === (string) $staff->id)>{{ $staff->user->name }}</option>
            @endforeach
        </select>

        <select name="status">
            <option value="">All statuses</option>
            <option value="scheduled" @selected(request('status') === 'scheduled')>Scheduled</option>
            <option value="confirmed" @selected(request('status') === 'confirmed')>Confirmed</option>
            <option value="completed" @selected(request('status') === 'completed')>Completed</option>
            <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
            <option value="missed"    @selected(request('status') === 'missed')>Missed</option>
        </select>

        <button type="submit" class="btn btn-primary btn-sm">Filter</button>

        @if (request()->anyFilled(['date', 'staff', 'status']))
            <a href="{{ route('receptionist.appointments.index') }}" class="btn btn-secondary btn-sm">Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        @if ($appointments->isEmpty())
            <div class="empty-state">
                <span class="material-symbols-outlined">calendar_today</span>
                <p>No appointments match your filters.</p>
            </div>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Client</th>
                        <th>Property</th>
                        <th>Staff</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($appointments as $appointment)
                        <tr>
                            <td>
                                <div class="cell-title">{{ $appointment->scheduled_at->format('d M Y') }}</div>
                                <div class="cell-sub">{{ $appointment->scheduled_at->format('h:i A') }}</div>
                            </td>
                            <td class="cell-title">{{ $appointment->application->client->full_name }}</td>
                            <td>
                                <div class="cell-title">{{ $appointment->application->property->title }}</div>
                                <div class="cell-sub">{{ $appointment->application->property->address }}</div>
                            </td>
                            <td>{{ $appointment->staff?->user->name ?? 'Unassigned' }}</td>
                            <td>
                                @php
                                    $statusClass = match ($appointment->status) {
                                        'confirmed'          => 'status-success',
                                        'scheduled'          => 'status-warning',
                                        'cancelled', 'missed' => 'status-danger',
                                        default              => 'status-neutral',
                                    };
                                @endphp
                                <span class="status {{ $statusClass }}">
                                    <span class="status-dot"></span>{{ $appointment->status }}
                                </span>
                            </td>
                            <td>
                                @if (in_array($appointment->status, ['scheduled', 'confirmed']))
                                    <div style="display: flex; gap: 6px;">
                                        <a href="{{ route('receptionist.appointments.edit', $appointment) }}" class="btn btn-secondary btn-sm">
                                            {{ $appointment->staff_id ? 'Edit' : 'Assign Staff' }}
                                        </a>

                                        <form method="POST" action="{{ route('receptionist.appointments.cancel', $appointment) }}"
                                              onsubmit="return confirm('Cancel this appointment?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-secondary btn-sm" style="color: var(--danger);">Cancel</button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{-- Pagination footer --}}
    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 16px; font-size: 12px;">
        <div style="color: #a0aec0;">
            @if ($appointments->total() > 0)
                Showing {{ $appointments->firstItem() }}–{{ $appointments->lastItem() }} of {{ $appointments->total() }}
            @else
                Showing 0 of 0
            @endif
        </div>

        <div style="display: flex; gap: 0.25rem; align-items: center;">
            @if ($appointments->onFirstPage())
                <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">« Prev</span>
            @else
                <a href="{{ $appointments->previousPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #ffffff; text-decoration: none; display: inline-block;">« Prev</a>
            @endif

            <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #111827;">{{ $appointments->currentPage() }}</span>

            @if ($appointments->hasMorePages())
                <a href="{{ $appointments->nextPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #ffffff; text-decoration: none; display: inline-block;">Next »</a>
            @else
                <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">Next »</span>
            @endif
        </div>
    </div>
@endsection