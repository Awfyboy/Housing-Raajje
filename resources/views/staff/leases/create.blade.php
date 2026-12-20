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
    .lease-field-label {
        font-size: 11px;
        color: #71829e;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        font-weight: 700;
        margin-bottom: 4px;
        display: block;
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

<div class="card mb-4">
    <div class="card-heading">
        <div>
            <div class="card-title">Listing details</div>
            <div class="card-subtitle">
                Application #{{ $application->id }} · Submitted {{ optional($application->submitted_at)->format('d M Y') }}
            </div>
        </div>
        <span class="status" style="background: #fff6df; color: #b45309;">
            Pending Signature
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

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="lease-field-label">Start Date</label>
                <input type="date" name="start_date" class="form-control"
                       value="{{ old('start_date', now()->addDays(3)->format('Y-m-d')) }}" required>
            </div>
            <div class="col-md-6">
                <label class="lease-field-label">End Date</label>
                <input type="date" name="end_date" class="form-control"
                       value="{{ old('end_date', now()->addYear()->format('Y-m-d')) }}" required>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="lease-field-label">Monthly Rent (MVR)</label>
                <input type="number" step="0.01" name="monthly_rent" class="form-control"
                       value="{{ old('monthly_rent', $application->property->monthly_rent) }}" required>
            </div>
            <div class="col-md-4">
                <label class="lease-field-label">Security Deposit (MVR)</label>
                <input type="number" step="0.01" name="security_deposit" class="form-control"
                       value="{{ old('security_deposit', $application->property->monthly_rent) }}">
            </div>
            <div class="col-md-4">
                <label class="lease-field-label">Advance Payment (MVR)</label>
                <input type="number" step="0.01" name="advance_payment" class="form-control"
                       value="{{ old('advance_payment', $application->property->monthly_rent) }}">
            </div>
        </div>

        <hr style="margin: 20px 0; border: 0; border-top: 1px solid var(--border);">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <p class="small text-muted mb-0" style="max-width: 520px;">
                Generating this lease creates pending payment records
            </p>
            <p class="small text-muted mb-0" style="max-width: 520px;">
                Both client and owner will then sign
            </p>
            <button type="submit" class="btn btn-primary">
                Generate Lease &amp; Send for Signatures
            </button>
        </div>
    </form>
</div>
@endsection