@extends('branch-manager.layouts.master')

@section('title', 'Payments & Finance')

@section('content')
<style>
    .bm-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 14px; margin-bottom: 20px; }
    .bm-summary-item { padding: 16px 18px; border: 1px solid #e6ecf3; border-radius: 12px; background: #fff; }
    .bm-summary-label { color: #71829e; font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
    .bm-summary-value { margin-top: 6px; color: #151e32; font-size: 24px; font-weight: 800; }
    .bm-table th { padding: .65rem .75rem; border-bottom: 1px solid #dfe6ef; color: #71829e; font-size: 11px; text-align: left; text-transform: uppercase; }
    .bm-table td { padding: .7rem .75rem; border-bottom: 1px solid #f1f4f8; color: #4a5568; font-size: 13px; vertical-align: top; }
</style>

<div class="page-heading">
    <div class="eyebrow">Operations Oversight</div>
    <h1 class="page-title">Payments &amp; Finance</h1>
    <p class="page-description">Monitor rental collections, deposits, outstanding balances, and branch financials.</p>
</div>

<section class="bm-summary" aria-label="Payment metrics">
    <div class="bm-summary-item"><div class="bm-summary-label">Collected This Month</div><div class="bm-summary-value">MVR {{ number_format($stats['collected'], 2) }}</div></div>
    <div class="bm-summary-item"><div class="bm-summary-label">Outstanding</div><div class="bm-summary-value">MVR {{ number_format($stats['outstanding'], 2) }}</div></div>
    <div class="bm-summary-item"><div class="bm-summary-label">Overdue</div><div class="bm-summary-value">MVR {{ number_format($stats['overdue'], 2) }}</div></div>
    <div class="bm-summary-item"><div class="bm-summary-label">Due-date Collection Rate</div><div class="bm-summary-value">{{ $stats['due_collection_rate'] }}%</div></div>
</section>

<div class="card">
    <div class="card-heading" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <h2 class="card-title">Payment Register</h2>
        <form method="GET" action="{{ route('branch-manager.operations.payments') }}" style="display: flex; gap: .5rem; flex-wrap: wrap;">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search reference, lease, tenant"
                class="form-control" style="padding: .5rem .75rem; border-radius: .5rem; border: 1px solid #ddd; min-width: 220px;">
            <select name="status" class="form-control" style="padding: .5rem .75rem; border-radius: .5rem; border: 1px solid #ddd;">
                <option value="">All statuses</option>
                @foreach ($statusOptions as $status)
                    <option value="{{ $status }}" @selected($statusFilter === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <select name="type" class="form-control" style="padding: .5rem .75rem; border-radius: .5rem; border: 1px solid #ddd;">
                <option value="">All payment types</option>
                @foreach ($typeOptions as $type)
                    <option value="{{ $type }}" @selected($typeFilter === $type)>{{ str_replace('_', ' ', ucfirst($type)) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary" style="padding: .5rem 1rem; font-size: 12px;">Filter</button>
            @if ($search || $statusFilter || $typeFilter)
                <a href="{{ route('branch-manager.operations.payments') }}" class="btn btn-secondary" style="padding: .5rem 1rem; font-size: 12px;">Clear</a>
            @endif
        </form>
    </div>

    <div style="overflow-x: auto;">
        @if ($payments->isEmpty())
            <div style="padding: 2rem; text-align: center; color: #71829e;">No payments match your filters.</div>
        @else
            <table class="bm-table" style="width: 100%; border-collapse: collapse;">
                <thead><tr><th>Lease / Property</th><th>Tenant</th><th>Amount</th><th>Type</th><th>Due / Paid</th><th>Reference</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($payments as $payment)
                        @php
                            $displayStatus = $payment->status === 'pending' && $payment->due_date && $payment->due_date->isBefore(today())
                                ? 'overdue'
                                : $payment->status;
                        @endphp
                        <tr>
                            <td>
                                <strong style="color: #151e32;">{{ $payment->lease?->lease_number ?: '#'.($payment->lease_id ?? $payment->id) }}</strong>
                                <div style="font-size: 11px; color: #71829e;">{{ $payment->lease?->property?->title ?? 'Property unavailable' }}</div>
                            </td>
                            <td>{{ $payment->lease?->client?->user?->name ?? '—' }}</td>
                            <td>MVR {{ number_format((float) $payment->amount, 2) }}</td>
                            <td>{{ str_replace('_', ' ', ucfirst($payment->payment_type)) }}</td>
                            <td>
                                {{ $payment->due_date?->format('d M Y') ?? '—' }}
                                @if ($payment->paid_at)
                                    <div style="font-size: 11px; color: #71829e;">Paid {{ $payment->paid_at->format('d M Y') }}</div>
                                @endif
                            </td>
                            <td>{{ $payment->transaction_reference ?: '—' }}</td>
                            <td><span class="status">{{ ucfirst($displayStatus) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if ($payments->hasPages())
        <div style="padding: 1rem;">{{ $payments->links() }}</div>
    @endif
</div>
@endsection
