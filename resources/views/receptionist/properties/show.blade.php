@extends('receptionist.layouts.master')

@section('title', $property->title)

@push('styles')
<style>
    /* ---------- Detail definition list (grid of label/value pairs) ---------- */
    .detail-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:16px 24px; margin:0; }
    .detail-grid dt { font-size:11px; color:var(--text-muted); text-transform:uppercase; letter-spacing:.08em; font-weight:800; }
    .detail-grid dd { margin:4px 0 0; font-weight:700; }
</style>
@endpush

@section('content')
    <div class="page-heading">
        <span class="eyebrow">Properties</span>
        <h1 class="page-title">{{ $property->title }}</h1>
        <p class="page-description">{{ $property->address }} · {{ $property->location }}</p>
    </div>

    <a href="{{ route('receptionist.properties.index') }}" class="btn btn-secondary" style="margin-bottom:18px;">
        <span class="material-symbols-outlined" style="font-size:16px;">arrow_back</span>
        Back to properties
    </a>

    <div class="card">
        <div class="card-heading">
            <div>
                <div class="card-title">Listing details</div>
                <div class="card-subtitle">Listed {{ $property->created_at?->format('d M Y') }}</div>
            </div>
            @php
                $statusClass = match ($property->status) {
                    'available'   => 'status-success',
                    'unavailable' => 'status-warning',
                    default       => 'status-neutral',
                };
            @endphp
            <span class="status {{ $statusClass }}">
                <span class="status-dot"></span>{{ $property->status }}
            </span>
        </div>

        <dl class="detail-grid">
            <div>
                <dt>Owner</dt>
                <dd>{{ $property->owner?->user?->name ?? '—' }}</dd>
            </div>
            <div>
                <dt>Branch</dt>
                <dd>{{ $property->branch?->name ?? 'Unassigned' }}</dd>
            </div>
            <div>
                <dt>Monthly rent</dt>
                <dd>MVR {{ number_format((float) $property->monthly_rent, 2) }}</dd>
            </div>
            <div>
                <dt>Type</dt>
                <dd style="text-transform:capitalize;">{{ $property->property_type }}</dd>
            </div>
            <div>
                <dt>Bedrooms</dt>
                <dd>{{ $property->bedrooms }}</dd>
            </div>
            <div>
                <dt>Bathrooms</dt>
                <dd>{{ $property->bathrooms ?? '—' }}</dd>
            </div>
        </dl>

        @if ($property->description)
            <hr style="margin:20px 0; border:0; border-top:1px solid var(--border);">
            <div class="card-title" style="margin-bottom:8px;">Description</div>
            <p style="margin:0; color:var(--text-body); line-height:1.7;">{{ $property->description }}</p>
        @endif
    </div>
@endsection