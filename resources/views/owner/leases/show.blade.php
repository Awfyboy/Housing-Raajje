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

    @if (session('success'))
        <div class="alert alert-success mb-4">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger mb-4">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger mb-4">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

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
            <div class="hr-card" style="height: auto;">
                <h3 class="hr-card-title mb-3">Tenant &amp; Lease Details</h3>
                <p class="eyebrow mb-1">Client</p>
                <div class="fw-bold">{{ $lease->client->user->name ?? '—' }}</div>
                <div class="small text-muted-custom mb-3">{{ $lease->client->user->email ?? '' }}</div>

                <p class="eyebrow mb-1">Security Deposit</p>
                <div class="fw-bold mb-3">MVR {{ number_format((float) $lease->security_deposit, 2) }}</div>

                <p class="eyebrow mb-1">Advance Payment</p>
                <div class="fw-bold mb-3">MVR {{ number_format((float) $lease->advance_payment, 2) }}</div>

                <div style="border-radius:8px; overflow:hidden; max-height:180px;">
                    <img
                        src="{{ $lease->property->image_url ?? asset(\App\Models\Entity\Property::DEFAULT_IMAGES[0]) }}"
                        alt="{{ $lease->property->title ?? '' }}"
                        style="width:100%; height:160px; object-fit:cover; display:block;"
                    >
                </div>

                @if (in_array($lease->status, ['pending_signature', 'draft'], true))
                    @if (! $lease->owner_signed_at)
                        <hr class="my-3">
                        @php
                            $advancePayment = $lease->payments->firstWhere('payment_type', 'advance');
                            $upfrontPayment = $advancePayment ?? $lease->payments->first();
                            $defaultDueDate = $upfrontPayment?->due_date?->format('Y-m-d')
                                ?? optional($lease->start_date)->format('Y-m-d');
                        @endphp

                        <form method="POST" action="{{ route('owner.leases.sign', $lease) }}">
                            @csrf
                            <label for="payment_due_date" class="form-label fw-bold small">
                                Confirm / Adjust Upfront Payment Due Date (Advance &amp; Deposit)
                            </label>
                            <input
                                type="date"
                                id="payment_due_date"
                                name="payment_due_date"
                                class="form-control"
                                value="{{ old('payment_due_date', $defaultDueDate) }}"
                            >
                            <div class="form-text small text-muted-custom mt-1 mb-3">
                                Only affects one-time Advance &amp; Deposit due dates. Recurring monthly rent keeps its schedule.
                            </div>
                            @error('payment_due_date')
                                <div class="text-danger small mb-2">{{ $message }}</div>
                            @enderror
                            <button type="submit" class="btn-hr">Sign Lease Agreement</button>
                        </form>
                    @else
                        <div class="alert alert-success mt-3 mb-0 py-2">
                            You signed this lease on <strong>{{ $lease->owner_signed_at->format('d M Y, H:i') }}</strong>.
                            @if ($lease->client_signed_at)
                                Client has also signed — awaiting staff final activation.
                            @else
                                Waiting for the client to sign.
                            @endif
                        </div>
                    @endif
                @elseif ($lease->status === 'active')
                    <div class="alert alert-success mt-3 mb-0 py-2">
                        Lease is active until <strong>{{ optional($lease->end_date)->format('d M Y') }}</strong>.
                    </div>
                @endif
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