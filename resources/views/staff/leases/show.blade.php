@extends('staff.layouts.master')

@section('title', 'Lease ' . $lease->lease_number)

@push('styles')
<style>
    .lease-label {
        font-size: 11px;
        color: #71829e;
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 0.04em;
        margin-bottom: 3px;
    }
    .lease-value {
        font-weight: 700;
        color: #151e32;
        font-size: 14px;
    }
    .lease-two-col {
        display: grid;
        grid-template-columns: 1.4fr 1fr;
        gap: 16px;
        margin-bottom: 16px;
    }
    .lease-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px 20px;
        margin: 0;
    }
    .lease-badge {
        font-size: 10px;
        padding: 0.25rem 0.55rem;
        border-radius: 4px;
        font-weight: 700;
        text-transform: uppercase;
        display: inline-block;
    }
    .lease-sig-box {
        border: 1px solid #eee5da;
        border-radius: 8px;
        padding: 12px 14px;
        margin-bottom: 10px;
    }
    .lease-sig-box:last-child { margin-bottom: 0; }

    .lease-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 16px;
    }

    @media (max-width: 900px) {
        .lease-two-col { grid-template-columns: 1fr; }
        .lease-grid-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .lease-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
</style>
@endpush

@section('content')
@php
    $isActive = $lease->status === 'active';
    $today = now()->startOfDay();

    $leaseStatusStyle = match ($lease->status) {
        'active'            => 'background: #e5f5ec; color: #33825a;',
        'pending_signature' => 'background: #fff6df; color: #b45309;',
        'terminated'        => 'background: #ffdad6; color: #ba1a1a;',
        default             => 'background: #f1f4f8; color: #71829e;',
    };
@endphp

<div class="page-heading">
    <div class="mb-3">
        <a href="{{ route('staff.leases.index') }}" class="btn btn-secondary px-3 py-2 rounded-pill fw-bold" style="font-size: 0.875rem;">
            ← Back to Leases
        </a>
    </div>

    <div class="d-flex justify-content-between align-items-end flex-wrap gap-2">
        <div>
            <p class="eyebrow mb-1">Lease Agreement · {{ $lease->lease_number }}</p>
            <h1 class="page-title mb-0">{{ $lease->property->title }}</h1>
            <p class="text-muted-custom mt-2 mb-0">
                {{ $lease->property->address }} · {{ $lease->property->location }}
            </p>
        </div>
        <span class="lease-badge" style="{{ $leaseStatusStyle }}">
            {{ str_replace('_', ' ', $lease->status) }}
        </span>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success mb-4">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger mb-4">{{ session('error') }}</div>
@endif

{{-- Summary Strip --}}
<div class="lease-summary-grid">
    <div class="card p-3">
        <div class="lease-label">Upfront (Advance + Deposit)</div>
        <div class="lease-value">MVR {{ number_format($upfrontTotal ?? 0, 2) }}</div>
    </div>
    <div class="card p-3">
        <div class="lease-label">Recurring Rent Total</div>
        <div class="lease-value">MVR {{ number_format($rentTotal ?? 0, 2) }}</div>
    </div>
    <div class="card p-3">
        <div class="lease-label">Collected So Far</div>
        <div class="lease-value" style="color:#33825a;">MVR {{ number_format($paidTotal ?? 0, 2) }}</div>
    </div>
    <div class="card p-3">
        <div class="lease-label">Outstanding</div>
        <div class="lease-value" style="color:#b45309;">MVR {{ number_format($unpaidTotal ?? 0, 2) }}</div>
    </div>
</div>

{{-- ONE ROW: Terms (left) + Signatures (right) --}}
<div class="lease-two-col">

    {{-- Lease Terms & Financials --}}
    <div class="card p-4">
        <div style="font-size:15px; color:#151e32; margin-bottom:14px; font-weight:700;">Lease Terms &amp; Financials</div>

        <div class="lease-grid-3" style="margin-bottom:16px;">
            <div>
                <div class="lease-label">Start Date</div>
                <div class="lease-value">{{ optional($lease->start_date)->format('d M Y') }}</div>
            </div>
            <div>
                <div class="lease-label">End Date</div>
                <div class="lease-value">{{ optional($lease->end_date)->format('d M Y') }}</div>
            </div>
            <div>
                <div class="lease-label">Executing Staff</div>
                <div class="lease-value">{{ $lease->staff->user->name ?? '—' }}</div>
            </div>
            <div>
                <div class="lease-label">Monthly Rent</div>
                <div class="lease-value">MVR {{ number_format((float) $lease->monthly_rent, 2) }}</div>
            </div>
            <div>
                <div class="lease-label">Security Deposit</div>
                <div class="lease-value">MVR {{ number_format((float) $lease->security_deposit, 2) }}</div>
            </div>
            <div>
                <div class="lease-label">Advance Payment</div>
                <div class="lease-value">MVR {{ number_format((float) $lease->advance_payment, 2) }}</div>
            </div>
        </div>

        <hr style="margin: 16px 0; border: 0; border-top: 1px solid var(--border);">

        <div class="lease-grid-3">
            <div>
                <div class="lease-label">Client (Tenant)</div>
                <div class="lease-value">{{ $lease->client->user->name ?? '—' }}</div>
                <div style="font-size:12px; color:#71829e;">{{ $lease->client->user->email ?? '' }}</div>
            </div>
            <div>
                <div class="lease-label">Property Owner</div>
                <div class="lease-value">{{ $lease->owner->user->name ?? '—' }}</div>
                <div style="font-size:12px; color:#71829e;">{{ $lease->owner->user->email ?? '' }}</div>
            </div>
            <div>
                <div class="lease-label">Branch</div>
                <div class="lease-value">{{ $lease->property->branch->name ?? '—' }}</div>
            </div>
        </div>
    </div>

    {{-- Digital Signatures --}}
    <div class="card p-4">
        <div style="font-size:15px; color:#151e32; margin-bottom:14px; font-weight:700;">Digital Signatures</div>

        <div class="lease-sig-box">
            <div class="d-flex justify-content-between align-items-center">
                <span class="fw-bold small">Client Signature</span>
                @if($lease->client_signed_at)
                    <span class="lease-badge" style="background:#e5f5ec; color:#33825a;">Signed</span>
                @else
                    <span class="lease-badge" style="background:#fff6df; color:#b45309;">Pending</span>
                @endif
            </div>
            <div style="font-size:12px; color:#71829e; margin-top:6px;">
                {{ $lease->client_signed_at
                    ? 'Signed on ' . $lease->client_signed_at->format('d M Y, H:i')
                    : 'Awaiting client signature (Client picks payment method on signing).' }}
            </div>
        </div>

        <div class="lease-sig-box">
            <div class="d-flex justify-content-between align-items-center">
                <span class="fw-bold small">Owner Signature</span>
                @if($lease->owner_signed_at)
                    <span class="lease-badge" style="background:#e5f5ec; color:#33825a;">Signed</span>
                @else
                    <span class="lease-badge" style="background:#fff6df; color:#b45309;">Pending</span>
                @endif
            </div>
            <div style="font-size:12px; color:#71829e; margin-top:6px;">
                {{ $lease->owner_signed_at
                    ? 'Signed on ' . $lease->owner_signed_at->format('d M Y, H:i')
                    : 'Awaiting owner signature.' }}
            </div>
        </div>

        <p style="font-size:12px; color:#71829e; margin:12px 0 0; line-height:1.5;">
            @if($isActive)
                Both parties signed. Client has chosen the payment method below — Staff verifies and confirms receipt.
            @else
                Once both parties sign, the lease becomes <strong>Active</strong> and payments unlock for verification.
            @endif
        </p>

        {{-- Final Approve & Activate Lease --}}
        @if (
            $lease->status !== 'active'
            && $lease->client_signed_at
            && $lease->owner_signed_at
        )
            <hr style="margin: 14px 0; border:0; border-top:1px solid var(--border);">
            <p style="font-size:12px; color:#151e32; font-weight:600; margin-bottom:10px;">
                Both client and owner have signed. Final check before activation:
            </p>
            <form method="POST" action="{{ route('staff.leases.activate', $lease) }}">
                @csrf
                <button type="submit" class="btn btn-primary" style="padding:0.45rem 0.9rem; font-size:12px;">
                    Final Approve &amp; Activate Lease
                </button>
            </form>
        @endif
    </div>
</div>

{{-- Payment Schedule --}}
<div class="card">
    <div class="card-heading d-flex justify-content-between align-items-center">
        <h2 class="card-title">Payment Schedule</h2>
        <a href="{{ route('staff.payments.index', ['search' => $lease->lease_number]) }}"
           class="btn btn-secondary" style="padding: 0.3rem 0.6rem; font-size: 11px;">
            Manage in Payments Tab →
        </a>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="border-bottom: 1px solid #dfe6ef;">
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Type / Description</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Amount</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Due Date</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Client Method</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Status</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Paid At</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Reference</th>
                </tr>
            </thead>
            <tbody>
                @forelse($lease->payments as $payment)
                    @php
                        $isUnpaid = $payment->status !== 'paid';
                        $isOverdue = $isUnpaid && $payment->due_date && $payment->due_date->lt($today);
                        $displayStatus = $payment->status === 'paid' ? 'paid' : ($isOverdue ? 'overdue' : $payment->status);

                        $pStyle = match($displayStatus) {
                            'paid'    => 'background:#e5f5ec; color:#33825a;',
                            'overdue' => 'background:#ffdad6; color:#ba1a1a;',
                            default   => 'background:#fff6df; color:#b45309;',
                        };
                    @endphp
                    <tr style="border-bottom: 1px solid #f1f4f8;">
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="text-transform: capitalize; font-weight: 600; color:#151e32;">
                                {{ $payment->payment_type }}
                            </div>
                            @if($payment->notes)
                                <div style="font-size: 11px; color: #71829e;">{{ $payment->notes }}</div>
                            @endif
                        </td>
                        <td style="padding: 0.6rem 0.75rem; font-weight: 700;">MVR {{ number_format((float) $payment->amount, 2) }}</td>
                        <td style="padding: 0.6rem 0.75rem; font-size: 12px; color: #71829e;">{{ optional($payment->due_date)->format('d M Y') ?? '—' }}</td>
                        <td style="padding: 0.6rem 0.75rem; font-size: 12px; color: #151e32; text-transform: capitalize;">
                            {{ $payment->payment_method ? str_replace('_', ' ', $payment->payment_method) : 'Not set by client' }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <span class="lease-badge" style="{{ $pStyle }}">{{ $displayStatus }}</span>
                        </td>
                        <td style="padding: 0.6rem 0.75rem; font-size: 12px;">{{ optional($payment->paid_at)->format('d M Y') ?? '—' }}</td>
                        <td style="padding: 0.6rem 0.75rem; font-size: 12px; color: #71829e;">{{ $payment->transaction_reference ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding: 1.5rem; text-align: center; color: #a0aec0;">No payments scheduled.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection