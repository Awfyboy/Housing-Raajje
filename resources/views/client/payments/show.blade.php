@extends('client.layouts.master')

@section('title', 'Lease ' . $lease->lease_number)
@section('activeNav', 'payments')

@push('styles')
<style>
    .detail-label {
        color: #88796d;
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 0.25rem;
    }
</style>
@endpush

@section('content')
<div class="container-xxl px-3 px-lg-4 py-4 py-lg-5">

    <div class="mb-4">
        <a href="{{ route('client.payments.index') }}" class="btn btn-hr px-4 py-2 rounded-pill fw-bold" style="font-size: 0.875rem;">
            ← Back to Leased Properties
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success mb-4">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger mb-4">{{ session('error') }}</div>
    @endif

    <div class="row g-4">
        <div class="col-12 col-lg-8">
            {{-- Property Info --}}
            <div class="card mb-4" style="border-radius:1rem; overflow:hidden;">
                <div style="height:320px; overflow:hidden;">
                    <img src="{{ $lease->property->image_url ?? asset(\App\Models\Entity\Property::DEFAULT_IMAGES[0]) }}"
                         alt="{{ $lease->property->title ?? 'Leased Property' }}"
                         style="width:100%; height:100%; object-fit:cover; display:block;">
                </div>
                <div class="p-4">
                    <p class="eyebrow mb-1">{{ ucfirst($lease->property->property_type ?? 'Property') }} · {{ $lease->property->location ?? '' }}</p>
                    <h1 class="section-heading mb-2">{{ $lease->property->title ?? 'Leased Property' }}</h1>
                    <p class="text-muted-custom mb-0">{{ $lease->property->address ?? '' }}</p>
                </div>
            </div>

            {{-- Payment Schedule --}}
            <div class="card p-4" style="border-radius:1rem;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 fw-bold mb-0">Payment Schedule</h2>
                    <span class="badge bg-success">Active Lease · {{ $lease->lease_number }}</span>
                </div>

                <div style="overflow-x:auto;">
                    <table style="width:100%; border-collapse:collapse; font-size:13px;">
                        <thead>
                            <tr style="border-bottom:1px solid #dfe6ef;">
                                <th style="padding:0.5rem 0.75rem; text-align:left; font-size:11px; text-transform:uppercase; color:#71829e; font-weight:700;">Type / Description</th>
                                <th style="padding:0.5rem 0.75rem; text-align:left; font-size:11px; text-transform:uppercase; color:#71829e; font-weight:700;">Amount</th>
                                <th style="padding:0.5rem 0.75rem; text-align:left; font-size:11px; text-transform:uppercase; color:#71829e; font-weight:700;">Due Date</th>
                                <th style="padding:0.5rem 0.75rem; text-align:left; font-size:11px; text-transform:uppercase; color:#71829e; font-weight:700;">Status</th>
                                <th style="padding:0.5rem 0.75rem; text-align:left; font-size:11px; text-transform:uppercase; color:#71829e; font-weight:700;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($lease->payments as $payment)
                                @php
                                    $pStatus = $payment->display_status ?? $payment->status;
                                    $badgeStyle = match ($pStatus) {
                                        'paid'      => 'background:#e5f5ec; color:#33825a;',
                                        'overdue'   => 'background:#ffdad6; color:#ba1a1a;',
                                        'due_today' => 'background:#e0f2fe; color:#0369a1;',
                                        default     => 'background:#fff6df; color:#b45309;',
                                    };
                                    $isFutureRent = $payment->status !== 'paid'
                                        && $payment->payment_type === 'rent'
                                        && $payment->due_date
                                        && $payment->due_date->copy()->startOfDay()->gt(now()->startOfDay());
                                    $hasSubmittedRef = $payment->status !== 'paid' && !empty($payment->transaction_reference);
                                @endphp
                                <tr style="border-bottom:1px solid #f1f4f8;">
                                    <td style="padding:0.75rem 0.75rem;">
                                        <div style="text-transform:capitalize; font-weight:600; color:#151e32;">
                                            {{ $payment->payment_type }}
                                        </div>
                                        @if($payment->notes)
                                            <div style="font-size:11px; color:#71829e;">{{ $payment->notes }}</div>
                                        @endif
                                    </td>
                                    <td style="padding:0.75rem 0.75rem; font-weight:700;">
                                        MVR {{ number_format((float) $payment->amount, 2) }}
                                    </td>
                                    <td style="padding:0.75rem 0.75rem; color:#71829e;">
                                        <div>{{ optional($payment->due_date)->format('d M Y') ?? '—' }}</div>
                                        @if($payment->status !== 'paid' && !empty($payment->due_text))
                                            <div style="font-size:11px; font-weight:700; margin-top:2px;
                                                color: {{ $pStatus === 'overdue' ? '#ba1a1a' : ($pStatus === 'due_today' ? '#0369a1' : '#71829e') }};">
                                                {{ $payment->due_text }}
                                            </div>
                                        @endif
                                    </td>
                                    <td style="padding:0.75rem 0.75rem;">
                                        <span style="font-size:10px; padding:0.25rem 0.55rem; border-radius:4px; font-weight:700; text-transform:uppercase; {{ $badgeStyle }}">
                                            {{ str_replace('_', ' ', $pStatus) }}
                                        </span>
                                        @if($payment->transaction_reference)
                                            <div style="font-size:10px; color:#71829e; margin-top:2px;">
                                                Ref: {{ $payment->transaction_reference }}
                                            </div>
                                        @endif
                                    </td>
                                    <td style="padding:0.75rem 0.75rem;">
                                        @if($payment->status === 'paid')
                                            <span class="small text-success fw-bold">
                                                Paid on {{ optional($payment->paid_at)->format('d M Y') }}
                                            </span>
                                        @elseif($hasSubmittedRef)
                                            <span class="small fw-bold" style="color:#0369a1;">
                                                Awaiting staff verification
                                            </span>
                                        @elseif($isFutureRent)
                                            <span class="small fw-bold text-muted-custom">
                                                {{ $payment->due_text }}
                                            </span>
                                        @else
                                            <form method="POST" action="{{ route('client.payments.submit', $payment) }}" style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                                @csrf
                                                <input type="text" name="transaction_reference" required placeholder="Transaction Ref"
                                                       value="{{ old('transaction_reference') }}"
                                                       style="font-size:11px; padding:0.3rem 0.5rem; border:1px solid #ddd; border-radius:4px; width:140px;">
                                                <button type="submit" class="btn btn-hr" style="padding:0.3rem 0.65rem; font-size:11px;">
                                                    Submit Payment
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" style="padding:1.5rem; text-align:center; color:#a0aec0;">
                                        No payments scheduled for this lease.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Right Column: Lease Summary --}}
        <div class="col-12 col-lg-4">
            <div class="card p-4" style="border-radius:1rem; position:sticky; top:100px;">
                <h2 class="h6 fw-bold mb-3 pb-2 border-bottom">Lease Summary</h2>

                <div class="mb-3">
                    <div class="detail-label">Lease Number</div>
                    <div class="fw-bold">{{ $lease->lease_number }}</div>
                </div>
                <div class="mb-3">
                    <div class="detail-label">Monthly Rent</div>
                    <div class="fw-bold">MVR {{ number_format((float) $lease->monthly_rent, 2) }}</div>
                </div>
                <div class="mb-3">
                    <div class="detail-label">Security Deposit</div>
                    <div class="fw-bold">MVR {{ number_format((float) $lease->security_deposit, 2) }}</div>
                </div>
                <div class="mb-3">
                    <div class="detail-label">Advance Payment</div>
                    <div class="fw-bold">MVR {{ number_format((float) $lease->advance_payment, 2) }}</div>
                </div>
                <div class="mb-3">
                    <div class="detail-label">Lease Period</div>
                    <div class="fw-bold">
                        {{ optional($lease->start_date)->format('d M Y') }} – {{ optional($lease->end_date)->format('d M Y') }}
                    </div>
                </div>
                <div class="mb-3">
                    <div class="detail-label">Property Owner</div>
                    <div class="fw-bold">{{ $lease->owner->user->name ?? 'Verified Owner' }}</div>
                </div>
                <div class="mb-3">
                    <div class="detail-label">Managed Branch</div>
                    <div class="fw-bold">{{ $lease->property->branch->name ?? 'Housing 4 Raajje' }}</div>
                </div>

                <hr class="my-3">

                {{-- Totals + Next Payment in sidebar --}}
                <div class="mb-3">
                    <div class="detail-label">Paid to Date</div>
                    <div class="fw-bold text-success">MVR {{ number_format($paidTotal ?? 0, 2) }}</div>
                </div>
                <div class="mb-3">
                    <div class="detail-label">Outstanding</div>
                    <div class="fw-bold" style="color:#b45309;">MVR {{ number_format($unpaidTotal ?? 0, 2) }}</div>
                </div>

                @if (!empty($nextPayment))
                    <div class="mb-0">
                        <div class="detail-label">Next Payment</div>
                        <div class="fw-bold" style="text-transform:capitalize;">
                            {{ $nextPayment->payment_type }} · MVR {{ number_format((float) $nextPayment->amount, 2) }}
                        </div>
                        <div class="small text-muted-custom">
                            Due {{ optional($nextPayment->due_date)->format('d M Y') }}
                            @if(!empty($nextPayment->due_text))
                                ({{ $nextPayment->due_text }})
                            @endif
                        </div>
                    </div>
                @else
                    <div class="mb-0">
                        <div class="detail-label">Next Payment</div>
                        <div class="fw-bold text-success">All settled</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection