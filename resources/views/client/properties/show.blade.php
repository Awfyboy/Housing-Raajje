@extends('client.layouts.master')

@section('title', $property->title)
@section('activeNav', 'properties')

@push('styles')
<style>
    .property-hero {
        width: 100%;
        height: 400px;
        object-fit: cover;
        border-radius: 1rem;
        background-color: #e3cdb8;
    }

    .property-detail-card {
        background: var(--hr-surface);
        border: 1px solid var(--hr-border);
        border-radius: 1rem;
        padding: 2rem;
    }

    .detail-label {
        color: #88796d;
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 0.25rem;
    }

    .detail-value {
        color: var(--hr-ink);
        font-size: 1.15rem;
        font-weight: 800;
    }

    .info-row {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        padding: 0.75rem 0;
        border-bottom: 1px solid #eee5da;
    }

    .info-row:last-child {
        border-bottom: 0;
    }

    .property-price-large {
        color: var(--hr-ink);
        font-size: 2rem;
        font-weight: 800;
        line-height: 1;
    }

    .property-price-large small {
        color: #84786e;
        font-size: 0.9rem;
        font-weight: 500;
    }

    .lease-highlight {
        background: #f4fbf7;
        border: 1px solid #c7ead6;
        border-radius: 1rem;
        padding: 1.75rem;
        margin-bottom: 1.5rem;
    }

    .due-date-box {
        min-height: 48px;
        display: flex;
        align-items: center;
        padding: 0 0.75rem;
        border: 1px solid var(--hr-border);
        border-radius: 0.375rem;
        background: #f8f5f1;
        color: var(--hr-ink);
        font-weight: 600;
    }
</style>
@endpush

@section('content')
<div class="container-xxl px-3 px-lg-4 py-4 py-lg-5">

    {{-- Back Button --}}
    <div class="mb-4">
        <a href="{{ route('client.properties.index') }}" class="btn btn-hr px-4 py-2 rounded-pill fw-bold" style="font-size: 0.875rem;">
            ← Back to Search
        </a>
    </div>

    {{-- Flash Messages --}}
    @if (session('success'))
        <div class="alert alert-success mb-4">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger mb-4">{{ session('error') }}</div>
    @endif

    {{-- Hero Image --}}
    <div class="mb-4 position-relative">
        <img
            src="{{ $property->image_url }}"
            alt="{{ $property->title }}"
            class="property-hero"
        >
        @if ($lease && in_array($lease->status, ['pending_signature', 'draft']))
            <span class="badge bg-warning text-dark position-absolute top-0 start-0 m-3" style="padding: 0.6rem 1rem; font-size: 0.75rem;">
                Lease Pending Signature
            </span>
        @elseif ($lease && $lease->status === 'active')
            <span class="badge bg-success position-absolute top-0 start-0 m-3" style="padding: 0.6rem 1rem; font-size: 0.75rem;">
                Active Lease
            </span>
        @else
            <span class="badge bg-light text-success position-absolute top-0 start-0 m-3" style="padding: 0.6rem 1rem; font-size: 0.75rem;">
                <span class="availability-dot" style="display: inline-block; width: 7px; height: 7px; border-radius: 50%; background-color: #46a773; margin-right: 0.35rem;"></span>
                Available Now
            </span>
        @endif
    </div>

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-3">
        <div>
            <p class="eyebrow mb-2">{{ ucfirst($property->property_type) }} · {{ $property->location }}</p>
            <h1 class="section-heading mb-0">{{ $property->title }}</h1>
            <p class="text-muted-custom mt-2 mb-0">
                {{ $property->address }}
            </p>
        </div>
    </div>

    {{-- Lease Agreement Signing Section (if lease exists for this client/property) --}}
    @if ($lease)
        <div class="lease-highlight">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
                <div>
                    <div class="detail-label mb-1">Lease Agreement · {{ $lease->lease_number }}</div>
                    <h3 class="h5 fw-bold mb-0">
                        @if ($lease->status === 'active')
                            Active Lease Agreement
                        @else
                            Lease Ready for Signature
                        @endif
                    </h3>
                </div>
                @php
                    $leaseBadge = match ($lease->status) {
                        'active'            => 'background:#e5f5ec; color:#33825a;',
                        'pending_signature' => 'background:#fff6df; color:#b45309;',
                        'draft'             => 'background:#f1f4f8; color:#71829e;',
                        'terminated'        => 'background:#ffdad6; color:#ba1a1a;',
                        default             => 'background:#f1f4f8; color:#71829e;',
                    };
                @endphp
                <span style="font-size:11px; padding:0.3rem 0.7rem; border-radius:50rem; font-weight:700; text-transform:uppercase; {{ $leaseBadge }}">
                    {{ str_replace('_', ' ', $lease->status) }}
                </span>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="detail-label">Start Date</div>
                    <div class="fw-bold">{{ optional($lease->start_date)->format('d M Y') }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="detail-label">End Date</div>
                    <div class="fw-bold">{{ optional($lease->end_date)->format('d M Y') }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="detail-label">Monthly Rent</div>
                    <div class="fw-bold">MVR {{ number_format((float) $lease->monthly_rent, 2) }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="detail-label">Deposit / Advance</div>
                    <div class="fw-bold">
                        MVR {{ number_format((float) $lease->security_deposit, 0) }} /
                        MVR {{ number_format((float) $lease->advance_payment, 0) }}
                    </div>
                </div>
            </div>

            @if (in_array($lease->status, ['pending_signature', 'draft']))
                @if (! $lease->client_signed_at)
                    <hr class="my-4">
                    <h4 class="h6 fw-bold mb-3">Sign Lease &amp; Set Payment Method</h4>

                    <form method="POST" action="{{ route('client.leases.sign', $lease) }}">
                        @csrf
                        <div class="row g-3 align-items-end">
                            <div class="col-12 col-md-6">
                                <label class="detail-label">Preferred Payment Method</label>
                                <select name="payment_method" class="form-select filter-control" required>
                                    <option value="">Choose payment method...</option>
                                    <option value="bank_transfer" @selected(old('payment_method') === 'bank_transfer')>Bank Transfer</option>
                                    <option value="cash" @selected(old('payment_method') === 'cash')>Cash</option>
                                    <option value="cheque" @selected(old('payment_method') === 'cheque')>Cheque</option>
                                    <option value="online" @selected(old('payment_method') === 'online')>Online</option>
                                </select>
                                @error('payment_method')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="detail-label">Payment Due Date (Set by Lease)</label>
                                <div class="due-date-box">
                                    {{ optional($lease->start_date)->format('d M Y') }}
                                </div>
                                <div class="small text-muted-custom mt-1">
                                    Payments are due starting from the lease start date.
                                </div>
                            </div>

                            <div class="col-12 mt-3">
                                <button type="submit" class="btn btn-hr py-3 px-4">
                                    Sign Lease Agreement
                                </button>
                            </div>
                        </div>
                    </form>
                @else
                    <div class="alert alert-success mb-0 py-2">
                        You signed this lease on <strong>{{ $lease->client_signed_at->format('d M Y, H:i') }}</strong>.
                        @if ($lease->owner_signed_at)
                            Owner has also signed — awaiting staff final activation.
                        @else
                            Waiting for the property owner to sign.
                        @endif
                    </div>
                @endif
            @elseif ($lease->status === 'active')
                <div class="alert alert-success mb-0 py-2">
                    Both parties have signed and the lease is active until
                    <strong>{{ optional($lease->end_date)->format('d M Y') }}</strong>.
                </div>
            @endif
        </div>
    @endif

    <div class="row g-4">
        {{-- Left Column: Description + Specs --}}
        <div class="col-12 col-lg-8">
            <div class="property-detail-card mb-4">
                <h3 class="hr-card-title mb-3">About this property</h3>
                <p class="text-muted-custom" style="line-height: 1.7;">
                    {{ $property->description ?? 'No description provided.' }}
                </p>

                <hr class="my-4">

                <h4 class="h6 fw-bold mb-3">Key Details</h4>
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <div class="detail-label">Bedrooms</div>
                        <div class="detail-value">{{ $property->bedrooms }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="detail-label">Bathrooms</div>
                        <div class="detail-value">{{ $property->bathrooms ?? '-' }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="detail-label">Property Type</div>
                        <div class="detail-value">{{ ucfirst($property->property_type) }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="detail-label">Location</div>
                        <div class="detail-value">{{ $property->location }}</div>
                    </div>
                </div>
            </div>

            {{-- Extra Info Rows --}}
            <div class="property-detail-card">
                <div class="info-row">
                    <div>
                        <div class="detail-label">Managed by</div>
                        <div class="fw-bold">{{ $property->branch->name ?? 'Housing 4 Raajje' }}</div>
                    </div>
                </div>
                <div class="info-row">
                    <div>
                        <div class="detail-label">Property Owner</div>
                        <div class="fw-bold">{{ $property->owner->user->name ?? 'Verified Owner' }}</div>
                    </div>
                </div>
                <div class="info-row">
                    <div>
                        <div class="detail-label">Lease Duration</div>
                        <div class="fw-bold">
                            @if ($lease)
                                {{ optional($lease->start_date)->format('d M Y') }} – {{ optional($lease->end_date)->format('d M Y') }}
                            @else
                                Flexible (6 - 36 months)
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column: Price + CTA --}}
        <div class="col-12 col-lg-4">
            <div class="property-detail-card" style="position: sticky; top: 100px;">
                <div class="detail-label mb-1">Monthly Rent</div>
                <div class="property-price-large mb-4">
                    MVR {{ number_format($lease->monthly_rent ?? $property->monthly_rent, 0) }}
                    <small>/ month</small>
                </div>

                <hr class="my-4">

                <div class="mb-4">
                    <div class="detail-label mb-1">Deposit</div>
                    <div class="fw-bold">
                        MVR {{ number_format($lease->security_deposit ?? $property->monthly_rent, 0) }}
                    </div>
                </div>

                <div class="mb-4">
                    <div class="detail-label mb-1">Advance Payment</div>
                    <div class="fw-bold">
                        MVR {{ number_format($lease->advance_payment ?? $property->monthly_rent, 0) }}
                    </div>
                </div>

                <hr class="my-4">

                <div class="d-grid gap-2">
                    @auth
                        @if ($lease && $lease->status === 'active')
                            <div class="alert alert-success small py-2 mb-2">
                                You have an active lease on this property.
                            </div>
                        @elseif ($lease && in_array($lease->status, ['pending_signature', 'draft']))
                            <div class="alert alert-warning small py-2 mb-2">
                                Lease agreement is awaiting signatures above.
                            </div>
                        @elseif ($hasApplied)
                            @unless (session('application_submitted'))
                                <div class="alert alert-info small py-2 mb-2">
                                    You've already applied for this property.
                                </div>
                            @endunless
                            <a href="{{ route('client.applications.index') }}" class="btn btn-outline-secondary py-3 w-100">
                                View My Application →
                            </a>
                        @elseif ($property->status === \App\Models\Entity\Property::STATUS_AVAILABLE)
                            <form action="{{ route('client.applications.store', $property) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-hr py-3 w-100">
                                    Apply for this Property
                                </button>
                            </form>
                        @endif

                        {{-- A viewing can only be requested after an active application exists. --}}
                        @if ($application)
                            @if ($activeViewing)
                                <div class="alert alert-info small py-2 mb-2">
                                    Viewing scheduled for {{ $activeViewing->scheduled_at->format('d M Y, h:i A') }}.
                                    @if ($activeViewing->staff)
                                        Staff: {{ $activeViewing->staff->user->name }}.
                                    @else
                                        Staff details will appear here once available.
                                    @endif
                                </div>
                                <a href="{{ route('client.schedule.index') }}" class="btn btn-outline-secondary py-3">
                                    View Your Schedule
                                </a>
                            @else
                                <form action="{{ route('client.applications.viewings.store', $application) }}" method="POST" class="text-start">
                                    @csrf
                                    <h2 class="h6 fw-bold">Request a Viewing (Optional)</h2>
                                    <label for="viewing-scheduled-at" class="form-label small">Preferred date and time</label>
                                    <input id="viewing-scheduled-at" type="datetime-local" name="scheduled_at"
                                           min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ old('scheduled_at') }}"
                                           class="form-control mb-2" required>
                                    @error('scheduled_at')
                                        <div class="text-danger small mb-2">{{ $message }}</div>
                                    @enderror
                                    <label for="viewing-notes" class="form-label small">Notes (optional)</label>
                                    <textarea id="viewing-notes" name="notes" rows="2" maxlength="500"
                                              class="form-control mb-2">{{ old('notes') }}</textarea>
                                    @error('notes')
                                        <div class="text-danger small mb-2">{{ $message }}</div>
                                    @enderror
                                    <button type="submit" class="btn btn-outline-secondary py-3 w-100">
                                        Request a Viewing
                                    </button>
                                </form>
                            @endif
                        @else
                            <p class="text-muted-custom small mb-0">
                                Apply for this property before requesting an optional viewing.
                            </p>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn btn-hr py-3 w-100">
                            Log in to Apply
                        </a>
                    @endauth
                </div>

                @if (! $lease)
                    <p class="text-muted-custom small text-center mt-3 mb-0">
                        By applying, you agree to our terms and confirm that your profile information is accurate.
                    </p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection