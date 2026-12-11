@extends('branch-manager.layouts.master')

@section('title', isset($property) ? $property->title : 'Registration Details')

@section('content')
<div class="page-heading">
    <div class="mb-3">
        <a href="{{ isset($property) ? route('branch-manager.properties.index') : route('branch-manager.properties.registrations') }}" class="btn btn-secondary px-3 py-2 rounded-pill fw-bold" style="font-size: 0.875rem;">
            ← {{ isset($property) ? 'Back to Properties' : 'Back to Queue' }}
        </a>
    </div>
    <div class="d-flex align-items-center gap-3 flex-wrap">
        <h1 class="page-title mb-0">{{ isset($property) ? $property->title : 'Registration Details' }}</h1>
        
        {{-- Show status ONLY if it's a registration --}}
        @if(isset($registration))
            @php
                $statusStyle = match ($registration->status) {
                    'approved' => 'background: #e5f5ec; color: #33825a;',
                    'rejected' => 'background: #ffdad6; color: #ba1a1a;',
                    'pending'  => 'background: #fff6df; color: #b45309;',
                    default    => 'background: #f1f4f8; color: #71829e;',
                };
            @endphp
            <span style="font-size: 11px; padding: 0.35rem 0.75rem; border-radius: 50rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; {{ $statusStyle }}">
                {{ $registration->status }}
            </span>
        @endif
    </div>
    <p class="page-description mt-2">
        @if(isset($property))
            {{ $property->address }}
        @else
            Submitted on {{ optional($registration->submitted_at)->format('d M Y, H:i') }}
        @endif
    </p>
</div>

{{-- Rejection Reason Box (Only for registrations) --}}
@if(isset($registration) && $registration->status === 'rejected' && $registration->rejection_reason)
    <div class="alert alert-danger mb-4">
        <h4 class="h6 fw-bold mb-1">Rejection Reason</h4>
        <p class="mb-0">{{ $registration->rejection_reason }}</p>
        <div class="small mt-2 text-muted">Reviewed by: {{ $registration->reviewer->name ?? 'Unknown Staff' }} on {{ optional($registration->reviewed_at)->format('d M Y') }}</div>
    </div>
@endif

<div class="row g-4">
    {{-- Left Column: Property Details --}}
    <div class="col-12 col-lg-7">
        <div class="card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3 pb-3 border-bottom">About this Property</h3>
            <p class="text-muted-custom" style="line-height: 1.7;">
                @if(isset($property))
                    {{ $property->description ?? 'No description provided.' }}
                @else
                    {{ $registration->property->description ?? 'No description provided.' }}
                @endif
            </p>
        </div>

        <div class="card p-4">
            <h3 class="h6 fw-bold mb-3 pb-3 border-bottom">Key Details</h3>
            <div class="row g-3">
                <div class="col-6 col-md-3">
                    <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Bedrooms</div>
                    <div class="fw-bold mt-1">{{ isset($property) ? $property->bedrooms : $registration->property->bedrooms }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Bathrooms</div>
                    <div class="fw-bold mt-1">{{ (isset($property) ? $property->bathrooms : $registration->property->bathrooms) ?? '-' }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Type</div>
                    <div class="fw-bold mt-1" style="text-transform: capitalize;">{{ isset($property) ? $property->property_type : $registration->property->property_type }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Monthly Rent</div>
                    <div class="fw-bold mt-1">MVR {{ number_format(isset($property) ? $property->monthly_rent : $registration->property->monthly_rent, 0) }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Column: People & Timeline --}}
    <div class="col-12 col-lg-5">
        {{-- Owner Info --}}
        <div class="card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3 pb-3 border-bottom">{{ isset($registration) ? 'Submitted By' : 'Owner Information' }}</h3>
            <div class="mb-3">
                <div class="fw-bold">
                    {{ isset($property) ? ($property->owner->user->name ?? 'Unknown') : ($registration->property->owner->user->name ?? 'Unknown') }}
                </div>
                <div class="small text-muted">
                    {{ isset($property) ? ($property->owner->user->email ?? '—') : ($registration->property->owner->user->email ?? '—') }}
                </div>
                <div class="small text-muted">
                    {{ isset($property) ? ($property->owner->user->phone ?? '—') : ($registration->property->owner->user->phone ?? '—') }}
                </div>
            </div>
        </div>

        {{-- Property Location & Description (New) --}}
        <div class="card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3 pb-3 border-bottom">Location & Details</h3>
            <div class="mb-3">
                <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Address</div>
                <div class="fw-bold mt-1">{{ isset($property) ? $property->address : $registration->property->address }}</div>
            </div>
            <div class="mb-3">
                <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Island / Location</div>
                <div class="fw-bold mt-1">{{ isset($property) ? $property->location : $registration->property->location }}</div>
            </div>
            <div class="mb-0">
                <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Description</div>
                <div class="small text-muted mt-1">
                    @if(isset($property))
                        {{ $property->description ?? 'No description provided.' }}
                    @else
                        {{ $registration->property->description ?? 'No description provided.' }}
                    @endif
                </div>
            </div>
        </div>

        {{-- Review Timeline (Only for registrations) --}}
        @if(isset($registration))
            <div class="card p-4">
                <h3 class="h6 fw-bold mb-3 pb-3 border-bottom">Review Timeline</h3>
                <ul class="list-unstyled mb-0">
                    <li class="mb-3">
                        <div class="fw-bold" style="font-size: 13px;">Submitted</div>
                        <div class="small text-muted">{{ optional($registration->submitted_at)->format('d M Y, H:i') }}</div>
                    </li>
                    
                    @if($registration->reviewed_at)
                        <li class="mb-0">
                            <div class="fw-bold" style="font-size: 13px;">
                                Reviewed by {{ $registration->reviewer->name ?? 'Staff' }}
                                <span class="{{ $registration->status === 'approved' ? 'text-success' : 'text-danger' }}" style="font-size: 11px; margin-left: 4px;">
                                    ({{ ucfirst($registration->status) }})
                                </span>
                            </div>
                            <div class="small text-muted">{{ optional($registration->reviewed_at)->format('d M Y, H:i') }}</div>
                        </li>
                    @else
                        <li class="mb-0">
                            <div class="fw-bold" style="font-size: 13px;">Awaiting Review</div>
                            <div class="small text-muted">Pending staff action</div>
                        </li>
                    @endif
                </ul>
            </div>
        @endif
    </div>
</div>
@endsection