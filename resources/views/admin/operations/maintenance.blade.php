@extends('admin.layouts.master')

@section('title', 'Maintenance Requests')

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

    /* Branch breakdown */
    .branch-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:14px; margin-bottom:20px; }
    .branch-card { display:block; text-decoration:none; color:inherit; padding:14px 16px; border:1px solid var(--border); border-radius:var(--radius); background:var(--surface); box-shadow:var(--shadow); transition:border-color .15s ease; }
    .branch-card:hover { border-color:var(--text-muted); }
    .branch-card .branch-name { font-size:11px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:var(--text-muted); }
    .branch-stats { display:flex; gap:18px; margin-top:10px; }
    .branch-stats .num { font-size:22px; font-weight:800; line-height:1; }
    .branch-stats .lbl { font-size:10px; text-transform:uppercase; color:var(--text-muted); margin-top:4px; letter-spacing:.06em; }
</style>
@endpush

@section('content')
    <div class="page-heading">
        <span class="eyebrow">Operations</span>
        <h1 class="page-title">Maintenance Requests</h1>
        <p class="page-description">Monitor maintenance activity across all branches.</p>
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
            <div class="stat-label">Open</div>
            <div class="stat-value" style="color:var(--warning);">{{ $stats['open'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Resolved</div>
            <div class="stat-value" style="color:var(--success);">{{ $stats['resolved'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Urgent (Open)</div>
            <div class="stat-value" style="color:var(--danger);">{{ $stats['urgent'] }}</div>
        </div>
    </div>

    {{-- Branch breakdown --}}
    <div class="branch-grid">
        @foreach ($branchStats as $b)
            <a href="{{ route('admin.operations.maintenance', ['branch_id' => $b['branch']->id]) }}" class="branch-card">
                <div class="branch-name">{{ $b['branch']->name }}</div>
                <div class="branch-stats">
                    <div>
                        <div class="num" style="color:var(--text-primary);">{{ $b['total'] }}</div>
                        <div class="lbl">Total</div>
                    </div>
                    <div>
                        <div class="num" style="color:var(--warning);">{{ $b['open'] }}</div>
                        <div class="lbl">Open</div>
                    </div>
                    <div>
                        <div class="num" style="color:var(--success);">{{ $b['resolved'] }}</div>
                        <div class="lbl">Resolved</div>
                    </div>
                </div>
            </a>
        @endforeach
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.operations.maintenance') }}" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search title, property, owner…">

        <select name="status">
            <option value="">All statuses</option>
            <option value="open"     @selected(request('status') === 'open')>Open</option>
            <option value="resolved" @selected(request('status') === 'resolved')>Resolved</option>
        </select>

        <select name="priority">
            <option value="">All priorities</option>
            @foreach (['low', 'medium', 'high', 'urgent'] as $p)
                <option value="{{ $p }}" @selected(request('priority') === $p)>{{ ucfirst($p) }}</option>
            @endforeach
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

        @if (request()->anyFilled(['q','status','priority','branch_id']))
            <a href="{{ route('admin.operations.maintenance') }}" class="btn btn-secondary btn-sm">Reset</a>
        @endif
    </form>

    {{-- Table --}}
    <div class="table-wrap">
        @if ($requests->isEmpty())
            <div class="empty-state">
                <span class="material-symbols-outlined">build</span>
                <p>No maintenance requests match your filters.</p>
            </div>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Property</th>
                        <th>Branch</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Reported</th>
                        <th>Assigned Staff</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($requests as $item)
                        <tr>
                            <td>
                                <div class="prop-title">{{ $item->title }}</div>
                                <div class="prop-sub">#{{ $item->id }} · by {{ $item->reporter->name ?? '—' }}</div>
                            </td>
                            <td>
                                <div class="prop-title">{{ $item->property?->title ?? 'Property Deleted' }}</div>
                                <div class="prop-sub">
                                    Owner: {{ $item->property?->owner?->user?->name ?? '—' }}
                                </div>
                            </td>
                            <td>{{ $item->property?->branch?->name ?? 'Unassigned' }}</td>
                            <td>
                                @php
                                    $priorityClass = match ($item->priority) {
                                        'urgent' => 'status-danger',
                                        'high'   => 'status-warning',
                                        'medium' => 'status-neutral',
                                        'low'    => 'status-success',
                                        default  => 'status-neutral',
                                    };
                                @endphp
                                <span class="status {{ $priorityClass }}">
                                    <span class="status-dot"></span>{{ $item->priority }}
                                </span>
                            </td>
                            <td>
                                @php
                                    $statusClass = match ($item->status) {
                                        'open'     => 'status-warning',
                                        'resolved' => 'status-success',
                                        default    => 'status-neutral',
                                    };
                                @endphp
                                <span class="status {{ $statusClass }}">
                                    <span class="status-dot"></span>{{ $item->status }}
                                </span>
                            </td>
                            <td>{{ optional($item->reported_at)->format('d M Y') ?? '—' }}</td>
                            <td>
                                @if ($item->assignedStaff)
                                    <div class="prop-title">{{ $item->assignedStaff->user->name ?? '—' }}</div>
                                    <div class="prop-sub">{{ $item->assignedStaff->employee_number }}</div>
                                @else
                                    <span class="prop-sub">Unassigned</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.operations.maintenance.show', $item) }}"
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
            @if ($requests->total() > 0)
                <span>Showing {{ $requests->firstItem() }}–{{ $requests->lastItem() }} of {{ $requests->total() }}</span>
            @else
                <span>Showing 0 of 0</span>
            @endif
        </div>
        <div style="display:flex; gap:0.25rem; align-items:center;">
            @if ($requests->onFirstPage())
                <span style="padding:0.4rem 0.75rem; border-radius:0.375rem; background:#f1f4f8; color:#ccc;">« Prev</span>
            @else
                <a href="{{ $requests->previousPageUrl() }}" style="padding:0.4rem 0.75rem; border-radius:0.375rem; background:#111827; color:#fff; text-decoration:none;">« Prev</a>
            @endif
            <span style="padding:0.4rem 0.75rem; border-radius:0.375rem; background:#f1f4f8; color:#111827;">{{ $requests->currentPage() }}</span>
            @if ($requests->hasMorePages())
                <a href="{{ $requests->nextPageUrl() }}" style="padding:0.4rem 0.75rem; border-radius:0.375rem; background:#111827; color:#fff; text-decoration:none;">Next »</a>
            @else
                <span style="padding:0.4rem 0.75rem; border-radius:0.375rem; background:#f1f4f8; color:#ccc;">Next »</span>
            @endif
        </div>
    </div>
@endsection