@extends('staff.layouts.master')

@section('title', 'Create Lease')

@push('styles')
<style>
    .detail-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px 24px;
        margin: 0;
    }
    .detail-grid dt {
        font-size: 11px;
        color: #71829e;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        font-weight: 700;
        margin-bottom: 4px;
    }
    .detail-grid dd {
        margin: 0;
        font-weight: 700;
        color: #151e32;
        font-size: 14px;
    }

    /* Lease form — scoped styles, no Bootstrap dependency */
    .lease-field-label {
        font-size: 11px;
        color: #71829e;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        font-weight: 700;
        margin-bottom: 6px;
        display: block;
    }
    .lease-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px 18px;
        margin-bottom: 20px;
    }
    .lease-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px 18px;
        margin-bottom: 20px;
    }
    .lease-field { display: flex; flex-direction: column; min-width: 0; }
    .lease-input {
        width: 100%;
        height: 42px;
        padding: 0 12px;
        border: 1px solid #d7e0ec;
        border-radius: 9px;
        background: #fff;
        color: #151e32;
        font-size: 13px;
        font-family: inherit;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    .lease-input:focus {
        outline: none;
        border-color: #111827;
        box-shadow: 0 0 0 3px rgba(17, 24, 39, .08);
    }
    .lease-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        margin-top: 22px;
        padding-top: 18px;
        border-top: 1px solid #eef2f7;
    }
    .lease-actions .hint {
        font-size: 12px;
        color: #71829e;
        line-height: 1.5;
        margin: 0;
        max-width: 560px;
    }
    @media (max-width: 700px) {
        .lease-grid-2,
        .lease-grid-3 { grid-template-columns: 1fr; }
        .lease-actions { flex-direction: column; align-items: stretch; }
        .lease-actions .btn { width: 100%; text-align: center; }
    }
</style>
@endpush

@section('content')
<div class="page-heading">
    <div class="mb-3">
        <a href="{{ route('staff.applications.show', $application) }}" class="btn btn-secondary px-3 py-2 rounded-pill fw-bold" style="font-size: 0.875rem;">
            ← Back to Application
        </a>
    </div>
    <div class="eyebrow">Rental Operations</div>
    <h1 class="page-title">Create Lease</h1>
    <p class="page-description">
        Setup lease terms for {{ $application->client->user->name }} — {{ $application->property->title }}
    </p>
</div>

@if ($errors->any())
    <div class="alert alert-danger mb-4">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Application & listing summary --}}
<div class="card mb-4">
    <div class="card-heading">
        <div>
            <div class="card-title">Listing details</div>
            <div class="card-subtitle">
                Application #{{ $application->id }} · Submitted {{ optional($application->submitted_at)->format('d M Y') }}
            </div>
        </div>
        <span class="status" style="background: #e5f5ec; color: #33825a;">
            Approved Application
        </span>
    </div>

    <dl class="detail-grid">
        <div>
            <dt>Owner</dt>
            <dd>{{ $application->property->owner->user->name ?? 'Unknown' }}</dd>
        </div>
        <div>
            <dt>Branch</dt>
            <dd>{{ $application->property->branch->name ?? 'Unassigned' }}</dd>
        </div>
        <div>
            <dt>Monthly Rent</dt>
            <dd>MVR {{ number_format((float) $application->property->monthly_rent, 2) }}</dd>
        </div>
        <div>
            <dt>Type</dt>
            <dd style="text-transform: capitalize;">{{ $application->property->property_type }}</dd>
        </div>
        <div>
            <dt>Bedrooms</dt>
            <dd>{{ $application->property->bedrooms }}</dd>
        </div>
        <div>
            <dt>Bathrooms</dt>
            <dd>{{ $application->property->bathrooms ?? '—' }}</dd>
        </div>
        <div>
            <dt>Client</dt>
            <dd>{{ $application->client->user->name ?? 'Unknown' }}</dd>
        </div>
        <div>
            <dt>Address</dt>
            <dd>{{ $application->property->address }} · {{ $application->property->location }}</dd>
        </div>
    </dl>

    @if ($application->property->description)
        <hr style="margin: 20px 0; border: 0; border-top: 1px solid var(--border);">
        <div class="card-title" style="margin-bottom: 8px;">Description</div>
        <p style="margin: 0; color: var(--text-body); line-height: 1.7;">
            {{ $application->property->description }}
        </p>
    @endif
</div>

{{-- Lease Terms Form --}}
<div class="card">
    <div class="card-heading">
        <div class="card-title">Lease Agreement Terms</div>
        <div class="card-subtitle">Set the duration and payment terms to generate the contract</div>
    </div>

    <form method="POST" action="{{ route('staff.leases.store') }}" style="padding: 20px;">
        @csrf
        <input type="hidden" name="application_id" value="{{ $application->id }}">

        {{-- Dates --}}
        <div class="lease-grid-2">
            <div class="lease-field">
                <label class="lease-field-label" for="start_date">Start Date</label>
                <input type="date" id="start_date" name="start_date" class="lease-input"
                       value="{{ old('start_date', now()->addDays(3)->format('Y-m-d')) }}" required>
            </div>
            <div class="lease-field">
                <label class="lease-field-label" for="end_date">End Date</label>
                <input type="date" id="end_date" name="end_date" class="lease-input"
                       value="{{ old('end_date', now()->addDays(3)->addYear()->subDay()->format('Y-m-d')) }}" required>
            </div>
        </div>

        {{-- Amounts --}}
        <div class="lease-grid-3">
            <div class="lease-field">
                <label class="lease-field-label" for="monthly_rent">Monthly Rent (MVR)</label>
                <input type="number" id="monthly_rent" step="0.01" name="monthly_rent" class="lease-input"
                       value="{{ old('monthly_rent', $application->property->monthly_rent) }}" required>
            </div>
            <div class="lease-field">
                <label class="lease-field-label" for="security_deposit">Security Deposit (MVR)</label>
                <input type="number" id="security_deposit" step="0.01" name="security_deposit" class="lease-input"
                       value="{{ old('security_deposit', $application->property->monthly_rent) }}">
            </div>
            <div class="lease-field">
                <label class="lease-field-label" for="advance_payment">Advance Payment (MVR)</label>
                <input type="number" id="advance_payment" step="0.01" name="advance_payment" class="lease-input"
                       value="{{ old('advance_payment', $application->property->monthly_rent) }}">
            </div>
        </div>

        <div class="lease-actions">
            <p class="hint">
                Generating this lease creates pending payment records for the advance, deposit and monthly rent.
                Both the client and the owner will then sign the agreement before staff activates it.
            </p>
            <button type="submit" class="btn btn-primary">
                Generate Lease &amp; Send for Signatures
            </button>
        </div>
    </form>
</div>
@endsection