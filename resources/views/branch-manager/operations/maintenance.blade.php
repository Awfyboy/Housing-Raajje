@extends('branch-manager.layouts.master')

@section('title', 'Maintenance Oversight')

@section('content')
<style>
    /* Inline stat strip — no Bootstrap dependency */
    .mnt-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }
    .mnt-stat {
        padding: 16px 18px;
        border: 1px solid #e6ecf3;
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
    }
    .mnt-stat-label {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: #71829e;
    }
    .mnt-stat-value {
        font-size: 28px;
        font-weight: 800;
        line-height: 1.1;
        margin-top: 6px;
    }
    .mnt-stat-sub {
        font-size: 11px;
        color: #71829e;
        margin-top: 4px;
    }
    @media (max-width: 640px) {
        .mnt-stats { grid-template-columns: 1fr; }
    }
</style>

<div class="page-heading">
    <div class="eyebrow">Operations Oversight</div>
    <h1 class="page-title">Maintenance</h1>
    <p class="page-description">Monitor property repair requests and resolution times for your branch.</p>
</div>

@if (session('success'))
    <div class="card" style="margin-bottom: 18px; border-left: 4px solid #33825a; padding: 12px 18px;">
        <span style="color: #33825a; font-weight: 700;">{{ session('success') }}</span>
    </div>
@endif

{{-- Received / Pending / Solved --}}
<div class="mnt-stats">
    <div class="mnt-stat">
        <div class="mnt-stat-label">Received</div>
        <div class="mnt-stat-value" style="color: #151e32;">{{ $stats['total'] }}</div>
        <div class="mnt-stat-sub">Total maintenance requests</div>
    </div>
    <div class="mnt-stat">
        <div class="mnt-stat-label">Pending</div>
        <div class="mnt-stat-value" style="color: #b45309;">{{ $stats['open'] }}</div>
        <div class="mnt-stat-sub">Still open in your branch</div>
    </div>
    <div class="mnt-stat">
        <div class="mnt-stat-label">Solved</div>
        <div class="mnt-stat-value" style="color: #33825a;">{{ $stats['resolved'] }}</div>
        <div class="mnt-stat-sub">Marked as resolved</div>
    </div>
</div>

<div class="card">
    <div class="card-heading d-flex justify-content-between align-items-center flex-wrap gap-3">
        <h2 class="card-title">Maintenance Requests</h2>

        <form method="GET" action="{{ route('branch-manager.operations.maintenance') }}" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search title, property, owner..."
                   class="form-control" style="padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd; min-width: 220px;">

            <select name="status" class="form-control" style="padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd;">
                <option value="">All Statuses</option>
                <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
                <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Resolved</option>
                <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>

            <select name="priority" class="form-control" style="padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd;">
                <option value="">All Priorities</option>
                @foreach (['low', 'medium', 'high', 'urgent'] as $p)
                    <option value="{{ $p }}" {{ request('priority') === $p ? 'selected' : '' }}>{{ ucfirst($p) }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 12px;">Filter</button>

            @if (request('q') || request('status') || request('priority'))
                <a href="{{ route('branch-manager.operations.maintenance') }}" class="btn btn-secondary" style="padding: 0.5rem 1rem; font-size: 12px;">Clear</a>
            @endif
        </form>
    </div>

    <div style="overflow-x: auto;">
        @if ($requests->isEmpty())
            <div style="padding: 2rem; text-align: center; color: #a0aec0;">
                No maintenance requests match your filters.
            </div>
        @else
            <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                <thead>
                    <tr style="border-bottom: 1px solid #dfe6ef;">
                        <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Property</th>
                        <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Issue</th>
                        <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Reported</th>
                        <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Assigned To</th>
                        <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Priority</th>
                        <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Status</th>
                        <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($requests as $item)
                        <tr style="border-bottom: 1px solid #f1f4f8;">
                            <td style="padding: 0.6rem 0.75rem;">
                                <div style="font-weight: 600; color: #151e32;">{{ $item->property->title ?? 'Deleted Property' }}</div>
                                <div style="font-size: 11px; color: #71829e;">
                                    Owner: {{ $item->property->owner->user->name ?? '—' }}
                                </div>
                            </td>
                            <td style="padding: 0.6rem 0.75rem; color: #4a5568; max-width: 320px;">
                                <div style="font-weight: 600; color: #151e32;">{{ $item->title }}</div>
                                <div style="font-size: 11px; color: #71829e; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    {{ \Illuminate\Support\Str::limit($item->description, 80) }}
                                </div>
                            </td>
                            <td style="padding: 0.6rem 0.75rem; color: #71829e; font-size: 12px;">
                                <div>{{ optional($item->reported_at)->format('d M Y') }}</div>
                                <div style="font-size: 11px;">by {{ $item->reporter->name ?? '—' }}</div>
                            </td>
                            <td style="padding: 0.6rem 0.75rem; color: #4a5568; font-size: 12px;">
                                {{ $item->assignedStaff->user->name ?? '—' }}
                            </td>
                            <td style="padding: 0.6rem 0.75rem;">
                                @php
                                    $priorityStyle = match ($item->priority) {
                                        'urgent' => 'background: #ffdad6; color: #ba1a1a;',
                                        'high'   => 'background: #fff6df; color: #b45309;',
                                        'medium' => 'background: #f1f4f8; color: #4a5568;',
                                        'low'    => 'background: #e5f5ec; color: #33825a;',
                                        default  => 'background: #f1f4f8; color: #71829e;',
                                    };
                                @endphp
                                <span style="font-size: 10px; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: 700; text-transform: uppercase; {{ $priorityStyle }}">
                                    {{ $item->priority }}
                                </span>
                            </td>
                            <td style="padding: 0.6rem 0.75rem;">
                                @php
                                    $statusStyle = match ($item->status) {
                                        'open'     => 'background: #fff6df; color: #b45309;',
                                        'resolved' => 'background: #e5f5ec; color: #33825a;',
                                        default    => 'background: #f1f4f8; color: #71829e;',
                                    };
                                @endphp
                                <span style="font-size: 10px; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: 700; text-transform: uppercase; {{ $statusStyle }}">
                                    {{ $item->status }}
                                </span>
                            </td>
                            <td style="padding: 0.6rem 0.75rem;">
                                <a href="{{ route('branch-manager.operations.maintenance.show', $item) }}"
                                   class="btn btn-secondary" style="padding: 0.3rem 0.6rem; font-size: 10px;">
                                    View
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if ($requests->hasPages())
        <div class="mt-4 d-flex justify-content-between align-items-center" style="font-size: 12px; padding: 1rem;">
            <div style="color: #a0aec0;">
                Showing {{ $requests->firstItem() }}–{{ $requests->lastItem() }} of {{ $requests->total() }}
            </div>
            <div style="display: flex; gap: 0.25rem;">
                @if ($requests->onFirstPage())
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">« Prev</span>
                @else
                    <a href="{{ $requests->previousPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">« Prev</a>
                @endif
                <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8;">{{ $requests->currentPage() }}</span>
                @if ($requests->hasMorePages())
                    <a href="{{ $requests->nextPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">Next »</a>
                @else
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">Next »</span>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection