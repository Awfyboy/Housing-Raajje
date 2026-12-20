@extends('branch-manager.layouts.master')

@section('title', 'Viewings Oversight')

@section('content')
<style>
    .bm-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 14px; margin-bottom: 20px; }
    .bm-summary-item { padding: 16px 18px; border: 1px solid #e6ecf3; border-radius: 12px; background: #fff; }
    .bm-summary-label { color: #71829e; font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
    .bm-summary-value { margin-top: 6px; color: #151e32; font-size: 26px; font-weight: 800; }
    .bm-table th { padding: .65rem .75rem; border-bottom: 1px solid #dfe6ef; color: #71829e; font-size: 11px; text-align: left; text-transform: uppercase; }
    .bm-table td { padding: .7rem .75rem; border-bottom: 1px solid #f1f4f8; color: #4a5568; font-size: 13px; vertical-align: top; }
</style>

<div class="page-heading">
    <div class="eyebrow">Operations Oversight</div>
    <h1 class="page-title">Viewings</h1>
    <p class="page-description">Monitor scheduled property viewings and staff feedback in your branch.</p>
</div>

<section class="bm-summary" aria-label="Viewing metrics">
    <div class="bm-summary-item"><div class="bm-summary-label">Total Viewings</div><div class="bm-summary-value">{{ number_format($stats['total']) }}</div></div>
    <div class="bm-summary-item"><div class="bm-summary-label">Upcoming</div><div class="bm-summary-value">{{ number_format($stats['upcoming']) }}</div></div>
    <div class="bm-summary-item"><div class="bm-summary-label">Completed</div><div class="bm-summary-value">{{ number_format($stats['completed']) }}</div></div>
    <div class="bm-summary-item"><div class="bm-summary-label">Client Interest</div><div class="bm-summary-value">{{ $stats['interested_rate'] }}%</div></div>
</section>

<div class="card">
    <div class="card-heading" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <h2 class="card-title">Viewing Log</h2>
        <form method="GET" action="{{ route('branch-manager.operations.viewings') }}" style="display: flex; gap: .5rem; flex-wrap: wrap;">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search property, client, staff"
                class="form-control" style="padding: .5rem .75rem; border-radius: .5rem; border: 1px solid #ddd; min-width: 220px;">
            <select name="status" class="form-control" style="padding: .5rem .75rem; border-radius: .5rem; border: 1px solid #ddd;">
                <option value="">All statuses</option>
                @foreach ($statusOptions as $status)
                    <option value="{{ $status }}" @selected($statusFilter === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary" style="padding: .5rem 1rem; font-size: 12px;">Filter</button>
            @if ($search || $statusFilter)
                <a href="{{ route('branch-manager.operations.viewings') }}" class="btn btn-secondary" style="padding: .5rem 1rem; font-size: 12px;">Clear</a>
            @endif
        </form>
    </div>

    <div style="overflow-x: auto;">
        @if ($viewings->isEmpty())
            <div style="padding: 2rem; text-align: center; color: #71829e;">No viewings match your filters.</div>
        @else
            <table class="bm-table" style="width: 100%; border-collapse: collapse;">
                <thead><tr><th>Property</th><th>Client</th><th>Date & Time</th><th>Staff Member</th><th>Feedback</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($viewings as $viewing)
                        <tr>
                            <td>
                                <strong style="color: #151e32;">{{ $viewing->application?->property?->title ?? 'Property unavailable' }}</strong>
                                <div style="font-size: 11px; color: #71829e;">{{ $viewing->application?->property?->location ?? '—' }}</div>
                            </td>
                            <td>{{ $viewing->application?->client?->user?->name ?? '—' }}</td>
                            <td>
                                {{ $viewing->scheduled_at?->format('d M Y') ?? '—' }}
                                <div style="font-size: 11px; color: #71829e;">{{ $viewing->scheduled_at?->format('g:i A') ?? '' }}</div>
                            </td>
                            <td>{{ $viewing->staff?->user?->name ?? 'Unassigned' }}</td>
                            <td>
                                @if ($viewing->feedback)
                                    <div>{{ $viewing->feedback->rating ? $viewing->feedback->rating.'/5' : 'No rating' }} · {{ $viewing->feedback->interested ? 'Interested' : 'Not interested' }}</div>
                                    <div style="max-width: 260px; color: #71829e; font-size: 11px;">{{ \Illuminate\Support\Str::limit($viewing->feedback->comments ?? '', 100) }}</div>
                                @else
                                    <span style="color: #a0aec0;">Not recorded</span>
                                @endif
                            </td>
                            <td><span class="status">{{ ucfirst($viewing->status) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if ($viewings->hasPages())
        <div style="padding: 1rem;">{{ $viewings->links() }}</div>
    @endif
</div>
@endsection
