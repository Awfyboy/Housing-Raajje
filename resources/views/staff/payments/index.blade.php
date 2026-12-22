@extends('staff.layouts.master')

@section('title', 'Payments')

@push('styles')
<style>
    .pay-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }
    .pay-stat-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        padding: 16px 18px;
    }
    .pay-stat-label {
        font-size: 11px;
        color: #71829e;
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 0.04em;
    }
    .pay-stat-value {
        font-size: 22px;
        font-weight: 800;
        margin-top: 4px;
        color: #151e32;
    }
    .client-paid-badge {
        display: inline-block;
        font-size: 10px;
        padding: 0.25rem 0.55rem;
        border-radius: 4px;
        font-weight: 800;
        text-transform: uppercase;
        background: #e0f2fe;
        color: #0369a1;
        margin-bottom: 6px;
    }
    @media (max-width: 992px) {
        .pay-stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 576px) {
        .pay-stats-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
<div class="page-heading">
    <div class="eyebrow">Rental Operations</div>
    <h1 class="page-title">Payments</h1>
    <p class="page-description">Verify and confirm client payments for your branch.</p>
</div>

@if (session('status'))
    <div class="alert alert-success mb-4">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger mb-4">{{ session('error') }}</div>
@endif

{{-- Summary Cards --}}
<div class="pay-stats-grid">
    <div class="pay-stat-card">
        <div class="pay-stat-label">Total Collected</div>
        <div class="pay-stat-value" style="color:#33825a;">MVR {{ number_format((float) $stats['collected'], 2) }}</div>
    </div>
    <div class="pay-stat-card">
        <div class="pay-stat-label">Awaiting Verification</div>
        <div class="pay-stat-value" style="color:#0369a1;">MVR {{ number_format((float) ($stats['awaiting_verification'] ?? 0), 2) }}</div>
    </div>
    <div class="pay-stat-card">
        <div class="pay-stat-label">Pending (Upcoming)</div>
        <div class="pay-stat-value" style="color:#b45309;">MVR {{ number_format((float) $stats['pending'], 2) }}</div>
    </div>
    <div class="pay-stat-card">
        <div class="pay-stat-label">Overdue</div>
        <div class="pay-stat-value" style="color:#ba1a1a;">MVR {{ number_format((float) $stats['overdue'], 2) }}</div>
    </div>
</div>

<div class="card">
    <div class="card-heading d-flex justify-content-between align-items-center flex-wrap gap-3">
        <h2 class="card-title">Payment Ledger</h2>

        <form method="GET" action="{{ route('staff.payments.index') }}" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Lease #, property, reference..."
                   class="form-control" style="padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd; min-width: 200px;">

            <select name="type" class="form-control" style="padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd;">
                <option value="">All Types</option>
                <option value="rent" {{ request('type') === 'rent' ? 'selected' : '' }}>Rent</option>
                <option value="deposit" {{ request('type') === 'deposit' ? 'selected' : '' }}>Deposit</option>
                <option value="advance" {{ request('type') === 'advance' ? 'selected' : '' }}>Advance</option>
            </select>

            <select name="status" class="form-control" style="padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd;">
                <option value="">All Statuses</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending (Upcoming)</option>
                <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>Overdue</option>
            </select>

            <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 12px;">Filter</button>
        </form>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="border-bottom: 1px solid #dfe6ef;">
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Lease / Property</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Type / Description</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Amount</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Client Method</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Due Date</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Status</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $payment)
                    @php
                        $leaseActive = ($payment->lease->status ?? null) === 'active';
                        $isUnpaid = $payment->status !== 'paid';
                        $clientSubmittedRef = $isUnpaid && !empty($payment->transaction_reference);
                        $isOverdue = $isUnpaid && $payment->due_date && $payment->due_date->lt(now()->startOfDay());
                    @endphp
                    <tr style="border-bottom: 1px solid #f1f4f8; {{ $clientSubmittedRef ? 'background: #f0f9ff;' : '' }}">
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="font-weight: 700; color: #151e32;">
                                <a href="{{ route('staff.leases.show', $payment->lease_id) }}" style="text-decoration:none; color:inherit;">
                                    {{ $payment->lease->lease_number ?? '—' }}
                                </a>
                            </div>
                            <div style="font-size: 11px; color: #71829e;">
                                {{ $payment->lease->property->title ?? '—' }} · {{ $payment->lease->client->user->name ?? '' }}
                            </div>
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="text-transform: capitalize; font-weight: 600; color: #4a5568;">
                                {{ $payment->payment_type }}
                            </div>
                            @if($payment->notes)
                                <div style="font-size: 11px; color: #71829e;">{{ $payment->notes }}</div>
                            @endif
                        </td>
                        <td style="padding: 0.6rem 0.75rem; font-weight: 700; color: #151e32; white-space: nowrap;">
                            MVR {{ number_format((float) $payment->amount, 2) }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem; font-size: 12px; color: #151e32; text-transform: capitalize;">
                            {{ $payment->payment_method ? str_replace('_', ' ', $payment->payment_method) : 'Not set' }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem; font-size: 11px; color: #71829e;">
                            <div>{{ optional($payment->due_date)->format('d M Y') ?? '—' }}</div>
                            @if($payment->status !== 'paid' && $payment->due_date)
                                @php
                                    $today = now()->startOfDay();
                                    $due   = $payment->due_date->copy()->startOfDay();
                                    if ($due->lt($today)) {
                                        $days = (int) $due->diffInDays($today);
                                        $txt = "Overdue by {$days} " . ($days === 1 ? 'day' : 'days');
                                        $col = '#ba1a1a';
                                    } elseif ($due->equalTo($today)) {
                                        $txt = 'Due today';
                                        $col = '#0369a1';
                                    } else {
                                        $days = (int) $today->diffInDays($due);
                                        $txt = "Due in {$days} " . ($days === 1 ? 'day' : 'days');
                                        $col = '#b45309';
                                    }
                                @endphp
                                <div style="font-weight:700; margin-top:2px; color: {{ $col }};">{{ $txt }}</div>
                            @endif
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            @php
                                $statusStyle = match (true) {
                                    $payment->status === 'paid' => 'background: #e5f5ec; color: #33825a;',
                                    $isOverdue                  => 'background: #ffdad6; color: #ba1a1a;',
                                    default                     => 'background: #fff6df; color: #b45309;',
                                };
                                $statusLabel = $payment->status === 'paid' ? 'paid' : ($isOverdue ? 'overdue' : $payment->status);
                            @endphp
                            <span style="font-size: 10px; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: 700; text-transform: uppercase; {{ $statusStyle }}">
                                {{ $statusLabel }}
                            </span>
                            @if($payment->paid_at)
                                <div style="font-size: 10px; color: #71829e; margin-top: 2px;">
                                    {{ $payment->paid_at->format('d M Y') }}
                                </div>
                            @endif
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            @if ($payment->status === 'paid')
                                <span style="font-size: 11px; color: #71829e;">
                                    Ref: {{ $payment->transaction_reference ?? '—' }}
                                </span>
                            @elseif (!$leaseActive)
                                <span style="font-size: 11px; color: #b45309; font-weight: 600;">
                                    Awaiting signatures
                                </span>
                            @elseif (!$payment->payment_method)
                                <span style="font-size: 11px; color: #b45309; font-weight: 600;">
                                    Awaiting client method
                                </span>
                            @else
                                {{-- Client submitted payment reference indicator --}}
                                @if ($clientSubmittedRef)
                                    <div>
                                        <span class="client-paid-badge">Client Reported Paid — Verify</span>
                                    </div>
                                @else
                                    <div style="font-size: 11px; color: #71829e; margin-bottom: 4px;">
                                        Waiting for client payment
                                    </div>
                                @endif

                                <form method="POST" action="{{ route('staff.payments.mark-paid', $payment) }}" style="display: flex; gap: 0.3rem; flex-wrap: wrap; align-items: center;">
                                    @csrf
                                    <input type="text" name="transaction_reference"
                                           value="{{ $payment->transaction_reference }}"
                                           placeholder="Transaction ref"
                                           style="font-size:11px; padding:0.3rem 0.5rem; border:1px solid #ddd; border-radius:4px; width:140px;">
                                    <button type="submit" class="btn btn-primary" style="padding: 0.3rem 0.6rem; font-size: 10px;">
                                        Confirm Paid
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding: 2rem; text-align: center; color: #a0aec0;">
                            No payments found for your branch.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($payments->hasPages())
        <div class="mt-4 d-flex justify-content-between align-items-center" style="font-size: 12px; padding: 1rem;">
            <div style="color: #a0aec0;">Showing {{ $payments->firstItem() }}–{{ $payments->lastItem() }} of {{ $payments->total() }}</div>
            <div style="display: flex; gap: 0.25rem;">
                @if ($payments->onFirstPage())
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">« Prev</span>
                @else
                    <a href="{{ $payments->previousPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">« Prev</a>
                @endif
                <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8;">{{ $payments->currentPage() }}</span>
                @if ($payments->hasMorePages())
                    <a href="{{ $payments->nextPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">Next »</a>
                @else
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">Next »</span>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection