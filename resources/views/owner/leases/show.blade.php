@extends('owner.layouts.master')

@section('title', 'Lease · ' . ($lease->property->title ?? $lease->lease_number))
@section('activeNav', 'leases')

@section('content')
<div class="page-container page-content">

    <div class="mb-4">
        <a href="{{ route('owner.leases.index') }}" class="text-link-hr mb-2">
            <span class="material-symbols-outlined fs-6">arrow_back</span> Back to Leases
        </a>
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mt-2">
            <div>
                <p class="eyebrow mb-1">Lease {{ $lease->lease_number }} · {{ $lease->property->location ?? '' }}</p>
                <h1 class="section-heading mb-0">{{ $lease->property->title ?? 'Leased Property' }}</h1>
                <p class="text-muted-custom mb-0 mt-1">{{ $lease->property->address ?? '' }}</p>
            </div>
            <span class="badge bg-dark text-uppercase p-2">{{ str_replace('_', ' ', $lease->status) }}</span>
        </div>
    </div>

    {{-- Summary cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="hr-card p-3">
                <p class="eyebrow mb-1">Monthly Rent</p>
                <div class="fw-bold fs-5">MVR {{ number_format((float) $lease->monthly_rent, 2) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="hr-card p-3">
                <p class="eyebrow mb-1">Total Paid</p>
                <div class="fw-bold fs-5 text-success">MVR {{ number_format($paidTotal, 2) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="hr-card p-3">
                <p class="eyebrow mb-1">Pending / Overdue</p>
                <div class="fw-bold fs-5 text-warning">MVR {{ number_format($pendingTotal, 2) }}</div>
                @if(($overdueTotal ?? 0) > 0)
                    <div class="small fw-bold text-danger mt-1">Overdue: MVR {{ number_format($overdueTotal, 2) }}</div>
                @endif
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="hr-card p-3">
                <p class="eyebrow mb-1">Lease Period</p>
                <div class="fw-bold" style="font-size:13px;">
                    {{ optional($lease->start_date)->format('d M Y') }} – {{ optional($lease->end_date)->format('d M Y') }}
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        {{-- Tenant & Lease details --}}
        <div class="col-12 col-lg-5">
            <div class="hr-card h-100">
                <h3 class="hr-card-title mb-3">Tenant &amp; Lease Details</h3>
                <p class="eyebrow mb-1">Client</p>
                <div class="fw-bold">{{ $lease->client->user->name ?? '—' }}</div>
                <div class="small text-muted-custom mb-3">{{ $lease->client->user->email ?? '' }}</div>

                <p class="eyebrow mb-1">Security Deposit</p>
                <div class="fw-bold mb-3">MVR {{ number_format((float) $lease->security_deposit, 2) }}</div>

                <p class="eyebrow mb-1">Advance Payment</p>
                <div class="fw-bold mb-3">MVR {{ number_format((float) $lease->advance_payment, 2) }}</div>

                <p class="eyebrow mb-1">Property Image</p>
                <div style="border-radius:8px; overflow:hidden; max-height:180px;">
                    <img
                        src="{{ $lease->property->image_url ?? asset(\App\Models\Entity\Property::DEFAULT_IMAGES[0]) }}"
                        alt="{{ $lease->property->title ?? '' }}"
                        style="width:100%; height:160px; object-fit:cover; display:block;"
                    >
                </div>
            </div>
        </div>

        {{-- Payment Schedule table --}}
        <div class="col-12 col-lg-7">
            <div class="hr-card h-100">
                <h3 class="hr-card-title mb-3">Payment Records</h3>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                        <thead>
                            <tr style="border-bottom: 1px solid #dfe6ef;">
                                <th style="padding: 0.5rem 0.65rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Type / Description</th>
                                <th style="padding: 0.5rem 0.65rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Amount</th>
                                <th style="padding: 0.5rem 0.65rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Due</th>
                                <th style="padding: 0.5rem 0.65rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Paid</th>
                                <th style="padding: 0.5rem 0.65rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($lease->payments as $payment)
                                @php
                                    $displayStatus = $payment->display_status ?? $payment->status;
                                    $stStyle = match($displayStatus) {
                                        'paid'      => 'background:#e5f5ec; color:#33825a;',
                                        'overdue'   => 'background:#ffdad6; color:#ba1a1a;',
                                        'due_today' => 'background:#e0f2fe; color:#0369a1;',
                                        default     => 'background:#fff6df; color:#b45309;',
                                    };
                                @endphp
                                <tr style="border-bottom: 1px solid #f1f4f8;">
                                    <td style="padding: 0.6rem 0.65rem;">
                                        <div style="text-transform: capitalize; font-weight: 600; color:#151e32;">
                                            {{ $payment->payment_type }}
                                        </div>
                                        @if($payment->notes)
                                            <div style="font-size:11px; color:#71829e;">{{ $payment->notes }}</div>
                                        @endif
                                    </td>
                                    <td style="padding: 0.6rem 0.65rem; font-weight: 700;">MVR {{ number_format((float) $payment->amount, 2) }}</td>
                                    <td style="padding: 0.6rem 0.65rem; font-size: 12px; color: #71829e;">
                                        <div>{{ optional($payment->due_date)->format('d M Y') ?? '—' }}</div>
                                        @if($payment->status !== 'paid' && !empty($payment->due_text))
                                            <div style="font-size:11px; font-weight:700;
                                                color: {{ $displayStatus === 'overdue' ? '#ba1a1a' : ($displayStatus === 'due_today' ? '#0369a1' : '#71829e') }};">
                                                {{ $payment->due_text }}
                                            </div>
                                        @endif
                                    </td>
                                    <td style="padding: 0.6rem 0.65rem; font-size: 12px;">{{ optional($payment->paid_at)->format('d M Y') ?? '—' }}</td>
                                    <td style="padding: 0.6rem 0.65rem;">
                                        <span style="font-size:10px; padding:0.2rem 0.5rem; border-radius:4px; font-weight:700; text-transform:uppercase; {{ $stStyle }}">
                                            {{ str_replace('_', ' ', $displayStatus) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" style="padding: 1.5rem; text-align: center; color: #a0aec0;">
                                        No payments recorded for this lease.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection