@extends('branch-manager.layouts.master')

@section('title', isset($property) ? $property->title : 'Registration Details')

@section('content')
@php
    $p = isset($property) ? $property : $registration->property;
@endphp

<div class="page-heading">
    <div class="mb-3">
        <a href="{{ isset($property) ? route('branch-manager.properties.index') : route('branch-manager.properties.registrations') }}"
           class="btn btn-secondary px-3 py-2 rounded-pill fw-bold" style="font-size: 0.875rem;">
            ← {{ isset($property) ? 'Back to Properties' : 'Back to Queue' }}
        </a>
    </div>
    <div class="d-flex justify-content-between align-items-end mt-2">
        <div>
            <p class="eyebrow mb-1">{{ ucfirst($p->property_type) }} · {{ $p->location }}</p>
            <h1 class="page-title mb-0">{{ $p->title }}</h1>
            <p class="text-muted-custom mt-2 mb-0">{{ $p->address }}</p>
        </div>
    </div>
</div>

{{-- Property image --}}
<div class="card mb-4" style="overflow:hidden; padding:0;">
    <img src="{{ $p->image_url }}"
         alt="{{ $p->title }}"
         style="width:100%; max-height:420px; object-fit:cover; display:block;">
</div>

{{-- Rejection reason box (registration only) --}}
@if(isset($registration) && $registration->status === 'rejected' && $registration->rejection_reason)
    <div class="alert alert-danger mb-4">
        <h4 class="h6 fw-bold mb-1">Rejection Reason</h4>
        <p class="mb-0">{{ $registration->rejection_reason }}</p>
        <div class="small mt-2 text-muted">
            Reviewed by: {{ $registration->reviewer->name ?? 'Unknown Staff' }}
            on {{ optional($registration->reviewed_at)->format('d M Y') }}
        </div>
    </div>
@endif

{{-- Listing details --}}
<div class="card mb-4">
    <div class="card-heading">
        <div>
            <div class="card-title">{{ isset($registration) ? 'Registration details' : 'Listing details' }}</div>
            <div class="card-subtitle">
                @if(isset($registration))
                    Submitted {{ optional($registration->submitted_at)->format('d M Y, H:i') }}
                @else
                    Created {{ $p->created_at?->format('d M Y') }}
                @endif
            </div>
        </div>
        @php
            $displayStatus = isset($registration) ? $registration->status : $p->status;
            $statusStyle = match ($displayStatus) {
                'available', 'approved'  => 'background: #e5f5ec; color: #33825a;',
                'rented'                 => 'background: #eee5da; color: #4a5568;',
                'pending'                => 'background: #fff6df; color: #b45309;',
                'unavailable', 'rejected' => 'background: #ffdad6; color: #ba1a1a;',
                default                  => 'background: #f1f4f8; color: #71829e;',
            };
        @endphp
        <span class="status" style="{{ $statusStyle }}">{{ $displayStatus }}</span>
    </div>

    <dl style="display:grid; grid-template-columns: repeat(auto-fit,minmax(220px,1fr)); gap:16px 24px; margin:0;">
        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Owner</dt>
            <dd style="margin:4px 0 0; font-weight:700;">{{ $p->owner->user->name ?? 'Unknown' }}</dd>
        </div>
        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Owner Contact</dt>
            <dd style="margin:4px 0 0; font-weight:700; font-size: 12px;">
                {{ $p->owner->user->email ?? '—' }}
                @if($p->owner->user->phone ?? null)
                    <span style="color:#71829e;"> · {{ $p->owner->user->phone }}</span>
                @endif
            </dd>
        </div>
        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Branch</dt>
            <dd style="margin:4px 0 0; font-weight:700;">{{ $p->branch->name ?? 'Unassigned' }}</dd>
        </div>
        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Monthly Rent</dt>
            <dd style="margin:4px 0 0; font-weight:700;">MVR {{ number_format($p->monthly_rent, 2) }}</dd>
        </div>
        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Type</dt>
            <dd style="margin:4px 0 0; font-weight:700; text-transform:capitalize;">{{ $p->property_type }}</dd>
        </div>
        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Bedrooms</dt>
            <dd style="margin:4px 0 0; font-weight:700;">{{ $p->bedrooms }}</dd>
        </div>
        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Bathrooms</dt>
            <dd style="margin:4px 0 0; font-weight:700;">{{ $p->bathrooms ?? '—' }}</dd>
        </div>
        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Location</dt>
            <dd style="margin:4px 0 0; font-weight:700;">{{ $p->location }}</dd>
        </div>
    </dl>

    @if ($p->description)
        <hr style="margin: 20px 0; border:0; border-top:1px solid var(--border);">
        <div class="card-title" style="margin-bottom:8px;">Description</div>
        <p style="margin:0; color:var(--text-body); line-height:1.7;">{{ $p->description }}</p>
    @endif
</div>

{{-- Review timeline (registration only) --}}
@if(isset($registration))
    <div class="card mb-4">
        <div class="card-heading">
            <div class="card-title">Review Timeline</div>
        </div>
        <div style="display:flex; gap:32px; flex-wrap:wrap;">
            <div>
                <div style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Submitted</div>
                <div style="margin-top:4px; font-weight:700; font-size: 13px;">
                    {{ optional($registration->submitted_at)->format('d M Y, H:i') }}
                </div>
            </div>
            <div>
                <div style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Reviewed by</div>
                @if($registration->reviewed_at)
                    <div style="margin-top:4px; font-weight:700; font-size: 13px;">
                        {{ $registration->reviewer->name ?? 'Staff' }}
                    </div>
                    <div style="font-size: 11px; color: #71829e;">
                        {{ optional($registration->reviewed_at)->format('d M Y, H:i') }}
                    </div>
                @else
                    <div style="margin-top:4px; font-weight:700; font-size: 13px; color:#b45309;">Awaiting Review</div>
                    <div style="font-size: 11px; color: #71829e;">Pending staff action</div>
                @endif
            </div>
        </div>
    </div>
@endif
@endsection