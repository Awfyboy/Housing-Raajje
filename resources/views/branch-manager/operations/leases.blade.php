@extends('branch-manager.layouts.master')

@section('title', 'Leases Oversight')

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
    <h1 class="page-title">Leases</h1>
    <p class="page-description">Monitor rental agreements, upcoming expirations, and branch rent commitments.</p>
</div>

<section class="bm-summary" aria-label="Lease metrics">
    <div class="bm-summary-item"><div class="bm-summary-label">Total Leases</div><div class="bm-summary-value">{{ number_format($stats['total']) }}</div></div>
    <div class="bm-summary-item"><div class="bm-summary-label">Active Today</div><div class="bm-summary-value">{{ number_format($stats['active']) }}</div></div>
    <div class="bm-summary-item"><div class="bm-summary-label">Expiring in 30 Days</div><div class="bm-summary-value">{{ number_format($stats['expiring']) }}</div></div>
    <div class="bm-summary-item"><div class="bm-summary-label">Pending Signature</div><div class="bm-summary-value">{{ number_format($stats['pending']) }}</div></div>
    <div class="bm-summary-item"><div class="bm-summary-label">Active Monthly Rent</div><div class="bm-summary-value" style="font-size: 21px;">MVR {{ number_format($stats['monthly_rent'], 2) }}</div></div>
</section>

<div class="card">
    <div class="card-heading" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <h2 class="card-title">Lease Register</h2>
        <form method="GET" action="{{ route('branch-manager.operations.leases') }}" style="display: flex; gap: .5rem; flex-wrap: wrap;">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search lease, property, tenant"
                class="form-control" style="padding: .5rem .75rem; border-radius: .5rem; border: 1px solid #ddd; min-width: 220px;">
            <select name="status" class="form-control" style="padding: .5rem .75rem; border-radius: .5rem; border: 1px solid #ddd;">
                <option value="">All statuses</option>
                @foreach ($statusOptions as $status)
                    <option value="{{ $status }}" @selected($statusFilter === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary" style="padding: .5rem 1rem; font-size: 12px;">Filter</button>
            @if ($search || $statusFilter)
                <a href="{{ route('branch-manager.operations.leases') }}" class="btn btn-secondary" style="padding: .5rem 1rem; font-size: 12px;">Clear</a>
            @endif
        </form>
    </div>

    <div style="overflow-x: auto;">
        @if ($leases->isEmpty())
            <div style="padding: 2rem; text-align: center; color: #71829e;">No leases match your filters.</div>
        @else
            <table class="bm-table" style="width: 100%; border-collapse: collapse;">
                <thead><tr><th>Lease</th><th>Property</th><th>Tenant</th><th>Term</th><th>Monthly Rent</th><th>Deposit</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($leases as $lease)
                        <tr>
                            <td><strong style="color: #151e32;">{{ $lease->lease_number ?: '#'.$lease->id }}</strong></td>
                            <td>
                                <strong style="color: #151e32;">{{ $lease->property?->title ?? 'Property unavailable' }}</strong>
                                <div style="font-size: 11px; color: #71829e;">{{ $lease->property?->location ?? '—' }}</div>
                            </td>
                            <td>{{ $lease->client?->user?->name ?? '—' }}</td>
                            <td>
                                {{ $lease->start_date?->format('d M Y') ?? '—' }}
                                <div style="font-size: 11px; color: #71829e;">to {{ $lease->end_date?->format('d M Y') ?? '—' }}</div>
                            </td>
                            <td>MVR {{ number_format((float) $lease->monthly_rent, 2) }}</td>
                            <td>MVR {{ number_format((float) $lease->security_deposit, 2) }}</td>
                            <td><span class="status">{{ str_replace('_', ' ', ucfirst($lease->status)) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if ($leases->hasPages())
        <div style="padding: 1rem;">{{ $leases->links() }}</div>
    @endif
</div>
@endsection
