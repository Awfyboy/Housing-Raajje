@extends('admin.layouts.master')

@section('title', 'Applications')

@push('styles')
<style>
    /*  Stats cards  */
    .stats-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:14px; margin-bottom:20px; }
    .stat-card  { padding:16px 18px; border:1px solid var(--border); border-radius:var(--radius); background:var(--surface); box-shadow:var(--shadow); }
    .stat-label { color:var(--text-muted); font-size:11px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; font-family: 'Manrope', sans-serif; }
    .stat-value { margin-top:4px; color:var(--text-primary); font-family: 'Manrope', sans-serif; font-size:26px; line-height:1.1; }

    /*  Filter bar  */
    .filter-bar { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:18px; padding:14px 16px; border:1px solid var(--border); border-radius:var(--radius); background:var(--surface); box-shadow:var(--shadow); }
    .filter-bar input, .filter-bar select { height:38px; padding:0 12px; border:1px solid var(--border); border-radius:8px; background:var(--surface-input); color:var(--text-body); font-size:12px; }
    .filter-bar input[type="search"] { flex:1; min-width:200px; }

    /* Data table  */
    .table-wrap { overflow-x:auto; border:1px solid var(--border); border-radius:var(--radius); background:var(--surface); box-shadow:var(--shadow); }
    table.data-table { width:100%; border-collapse:collapse; font-size:13px; }
    table.data-table th { padding:12px 16px; background:var(--surface-soft); color:var(--text-muted); font-size:10px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; text-align:left; white-space:nowrap; border-bottom:1px solid var(--border); }
    table.data-table td { padding:14px 16px; border-bottom:1px solid var(--border); color:var(--text-body); vertical-align:middle; }
    table.data-table tr:last-child td { border-bottom:0; }
    table.data-table tr:hover td { background:var(--surface-soft); }

    .prop-title { color:var(--text-primary); font-weight:700; }
    .prop-sub   { color:var(--text-muted); font-size:11px; margin-top:2px; }

    .btn-sm { min-height:30px; padding:5px 10px; font-size:11px; border-radius:6px; }

    .empty-state { padding:48px 20px; text-align:center; color:var(--text-muted); }
    .empty-state .material-symbols-outlined { font-size:42px; opacity:.5; display:block; margin-bottom:8px; }
</style>
@endpush

@section('content')
    <div class="page-heading">
        <span class="eyebrow">Operations</span>
        <h1 class="page-title">Applications</h1>
        <p class="page-description">Monitor client applications across all branches.</p>
    </div>

    @if (session('success'))
        <div class="card" style="margin-bottom:18px; border-left:4px solid var(--success); padding:12px 18px;">
            <span style="color:var(--success); font-weight:700;">{{ session('success') }}</span>
        </div>
    @endif
    @if (session('error'))
        <div class="card" style="margin-bottom:18px; border-left:4px solid var(--danger); padding:12px 18px;">
            <span style="color:var(--danger); font-weight:700;">{{ session('error') }}</span>
        </div>
    @endif

    {{-- Stats cards --}}
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total</div>
            <div class="stat-value">{{ $stats['total'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Pending</div>
            <div class="stat-value" style="color:var(--warning);">{{ $stats['pending'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Approved</div>
            <div class="stat-value" style="color:var(--success);">{{ $stats['approved'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Rejected</div>
            <div class="stat-value" style="color:var(--danger);">{{ $stats['rejected'] }}</div>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.operations.applications') }}" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search property title or client name…">

        <select name="status">
            <option value="">All statuses</option>
            <option value="pending"   @selected(request('status') === 'pending')>Pending</option>
            <option value="approved"  @selected(request('status') === 'approved')>Approved</option>
            <option value="rejected"  @selected(request('status') === 'rejected')>Rejected</option>
            <option value="withdrawn" @selected(request('status') === 'withdrawn')>Withdrawn</option>
        </select>

        <select name="branch_id">
            <option value="">All branches</option>
            @foreach ($branches as $branch)
                <option value="{{ $branch->id }}" @selected((int) request('branch_id') === $branch->id)>
                    {{ $branch->name }}
                </option>
            @endforeach
        </select>

        <button type="submit" class="btn btn-primary btn-sm">Filter</button>

        @if (request()->anyFilled(['q','status','branch_id']))
            <a href="{{ route('admin.operations.applications') }}" class="btn btn-secondary btn-sm">Reset</a>
        @endif
    </form>

    {{-- Table --}}
    <div class="table-wrap">
        @if ($applications->isEmpty())
            <div class="empty-state">
                <span class="material-symbols-outlined">assignment</span>
                <p>No applications match your filters.</p>
            </div>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Property</th>
                        <th>Client</th>
                        <th>Branch</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th>Reviewed By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($applications as $application)
                        <tr>
                            <td>
                                <div class="prop-title">{{ $application->property?->title ?? 'Property Deleted' }}</div>
                                <div class="prop-sub">
                                    {{ $application->property?->address ?? '—' }}
                                    @if ($application->property?->location)
                                        · {{ $application->property->location }}
                                    @endif
                                </div>
                            </td>
                            <td>{{ $application->client?->user?->name ?? 'Unknown Client' }}</td>
                            <td>{{ $application->property?->branch?->name ?? 'Unassigned' }}</td>
                            <td>
                                @php
                                    $statusClass = match ($application->status) {
                                        'approved'  => 'status-success',
                                        'pending'   => 'status-warning',
                                        'rejected'  => 'status-neutral',
                                        'withdrawn' => 'status-neutral',
                                        default     => 'status-neutral',
                                    };
                                @endphp
                                <span class="status {{ $statusClass }}">
                                    <span class="status-dot"></span>{{ str_replace('_', ' ', $application->status) }}
                                </span>
                            </td>
                            <td>{{ optional($application->submitted_at)->format('d M Y') ?? '—' }}</td>
                            <td>
                                @if ($application->reviewer)
                                    <div class="prop-title">{{ $application->reviewer->name }}</div>
                                    <div class="prop-sub">{{ optional($application->reviewed_at)->format('d M Y') }}</div>
                                @else
                                    <span class="prop-sub">Awaiting Staff</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.operations.applications.show', $application) }}"
                                   class="btn btn-secondary btn-sm">View Details</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{-- Pagination --}}
    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:16px; font-size:12px;">
        <div style="color:#a0aec0;">
            @if ($applications->total() > 0)
                <span>Showing {{ $applications->firstItem() }}–{{ $applications->lastItem() }} of {{ $applications->total() }}</span>
            @else
                <span>Showing 0 of 0</span>
            @endif
        </div>
        <div style="display:flex; gap:0.25rem; align-items:center;">
            @if ($applications->onFirstPage())
                <span style="padding:0.4rem 0.75rem; border-radius:0.375rem; background:#f1f4f8; color:#ccc;">« Prev</span>
            @else
                <a href="{{ $applications->previousPageUrl() }}" style="padding:0.4rem 0.75rem; border-radius:0.375rem; background:#111827; color:#fff; text-decoration:none;">« Prev</a>
            @endif
            <span style="padding:0.4rem 0.75rem; border-radius:0.375rem; background:#f1f4f8; color:#111827;">{{ $applications->currentPage() }}</span>
            @if ($applications->hasMorePages())
                <a href="{{ $applications->nextPageUrl() }}" style="padding:0.4rem 0.75rem; border-radius:0.375rem; background:#111827; color:#fff; text-decoration:none;">Next »</a>
            @else
                <span style="padding:0.4rem 0.75rem; border-radius:0.375rem; background:#f1f4f8; color:#ccc;">Next »</span>
            @endif
        </div>
    </div>
@endsection