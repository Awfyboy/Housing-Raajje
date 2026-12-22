@extends('staff.layouts.master')

@section('title', $property->title)

@section('content')
<div class="page-heading">
    <div class="mb-3">
        @php
            $backToRegistrations = request()->query('from') === 'registrations';
        @endphp
        <a href="{{ $backToRegistrations ? route('staff.properties.registrations') : route('staff.properties.index') }}" class="btn btn-secondary px-3 py-2 rounded-pill fw-bold" style="font-size: 0.875rem;">
            ← Back to {{ $backToRegistrations ? 'Registrations' : 'Properties' }}
        </a>
    </div>
    <div class="d-flex justify-content-between align-items-end mt-2">
        <div>
            <p class="eyebrow mb-1">{{ ucfirst($property->property_type) }} · {{ $property->location }}</p>
            <h1 class="page-title mb-0">{{ $property->title }}</h1>
            <p class="text-muted-custom mt-2 mb-0">{{ $property->address }}</p>
        </div>
    </div>
</div>

{{-- Property image --}}
<div class="card mb-4" style="overflow:hidden; padding:0;">
    <img src="{{ $property->image_url }}"
         alt="{{ $property->title }}"
         style="width:100%; max-height:420px; object-fit:cover; display:block;">
</div>

@if (session('status'))
    <div class="alert alert-success mb-4">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger mb-4">{{ session('error') }}</div>
@endif

{{-- Listing details --}}
<div class="card mb-4">
    <div class="card-heading">
        <div>
            <div class="card-title">Listing details</div>
            <div class="card-subtitle">Created {{ $property->created_at?->format('d M Y') }}</div>
        </div>
        @php
            $statusStyle = match ($property->status) {
                'available'   => 'background: #e5f5ec; color: #33825a;',
                'rented'      => 'background: #eee5da; color: #4a5568;',
                'pending'     => 'background: #fff6df; color: #b45309;',
                'unavailable' => 'background: #ffdad6; color: #ba1a1a;',
                default       => 'background: #f1f4f8; color: #71829e;',
            };
        @endphp
        <span class="status" style="{{ $statusStyle }}">{{ $property->status }}</span>
    </div>

    <dl style="display:grid; grid-template-columns: repeat(auto-fit,minmax(220px,1fr)); gap:16px 24px; margin:0;">
        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Owner</dt>
            <dd style="margin:4px 0 0; font-weight:700;">{{ $property->owner->user->name ?? 'Unknown' }}</dd>
        </div>
        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Branch</dt>
            <dd style="margin:4px 0 0; font-weight:700;">{{ $property->branch->name ?? 'Unassigned' }}</dd>
        </div>
        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Monthly Rent</dt>
            <dd style="margin:4px 0 0; font-weight:700;">MVR {{ number_format($property->monthly_rent, 2) }}</dd>
        </div>
        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Type</dt>
            <dd style="margin:4px 0 0; font-weight:700; text-transform:capitalize;">{{ $property->property_type }}</dd>
        </div>
        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Bedrooms</dt>
            <dd style="margin:4px 0 0; font-weight:700;">{{ $property->bedrooms }}</dd>
        </div>
        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Bathrooms</dt>
            <dd style="margin:4px 0 0; font-weight:700;">{{ $property->bathrooms ?? '—' }}</dd>
        </div>
    </dl>

    @if ($property->description)
        <hr style="margin: 20px 0; border:0; border-top:1px solid var(--border);">
        <div class="card-title" style="margin-bottom:8px;">Description</div>
        <p style="margin:0; color:var(--text-body); line-height:1.7;">{{ $property->description }}</p>
    @endif
</div>

{{-- Registration history --}}
@if ($property->registrations->isNotEmpty())
    <div class="card mb-4">
        <div class="card-heading">
            <div class="card-title">Registration history</div>
        </div>
        <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
            <thead>
                <tr>
                    <th style="padding: 8px 10px; text-align: left; border-bottom: 1px solid #eee5da; font-size: 10px; font-weight: 800; text-transform: uppercase; color: #71829e; background: #f4f7fb;">Submitted</th>
                    <th style="padding: 8px 10px; text-align: left; border-bottom: 1px solid #eee5da; font-size: 10px; font-weight: 800; text-transform: uppercase; color: #71829e; background: #f4f7fb;">By</th>
                    <th style="padding: 8px 10px; text-align: left; border-bottom: 1px solid #eee5da; font-size: 10px; font-weight: 800; text-transform: uppercase; color: #71829e; background: #f4f7fb;">Status</th>
                    <th style="padding: 8px 10px; text-align: left; border-bottom: 1px solid #eee5da; font-size: 10px; font-weight: 800; text-transform: uppercase; color: #71829e; background: #f4f7fb;">Reviewed by</th>
                    <th style="padding: 8px 10px; text-align: left; border-bottom: 1px solid #eee5da; font-size: 10px; font-weight: 800; text-transform: uppercase; color: #71829e; background: #f4f7fb;">Reviewed at</th>
                    <th style="padding: 8px 10px; text-align: left; border-bottom: 1px solid #eee5da; font-size: 10px; font-weight: 800; text-transform: uppercase; color: #71829e; background: #f4f7fb;">Reason</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($property->registrations as $reg)
                    @php
                        $regStatusStyle = match ($reg->status) {
                            'pending'   => 'background: #fff6df; color: #b45309; font-weight: 700;',
                            'approved'  => 'background: #e5f5ec; color: #33825a; font-weight: 700;',
                            'rejected'  => 'background: #ffdad6; color: #ba1a1a; font-weight: 700;',
                            default     => 'background: #f1f4f8; color: #71829e; font-weight: 700;',
                        };
                    @endphp
                    <tr>
                        <td style="padding: 8px 10px; border-bottom: 1px solid #f1f4f8;">{{ optional($reg->submitted_at)->format('d M Y') ?? '—' }}</td>
                        <td style="padding: 8px 10px; border-bottom: 1px solid #f1f4f8;">{{ $reg->submitter?->name ?? '—' }}</td>
                        <td style="padding: 8px 10px; border-bottom: 1px solid #f1f4f8; text-transform: capitalize; {{ $regStatusStyle }}">{{ $reg->status }}</td>
                        <td style="padding: 8px 10px; border-bottom: 1px solid #f1f4f8;">{{ $reg->reviewer?->name ?? '—' }}</td>
                        <td style="padding: 8px 10px; border-bottom: 1px solid #f1f4f8;">{{ optional($reg->reviewed_at)->format('d M Y') ?? '—' }}</td>
                        <td style="padding: 8px 10px; border-bottom: 1px solid #f1f4f8; color: #71829e;">{{ $reg->rejection_reason ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

{{-- Pending registration review --}}
@php
    $pending = $property->registrations->firstWhere('status', 'pending');
@endphp

@if ($pending)
    <div class="card" style="border-left: 4px solid #b45309;">
        <div class="card-title" style="margin-bottom:8px;">Pending registration review</div>
        <p style="margin:0 0 12px; color: #71829e; font-size:12px;">
            Submitted {{ optional($pending->submitted_at)->diffForHumans() }} by {{ $pending->submitter?->name ?? '—' }}.
        </p>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">

            {{-- Approve Form --}}
            <form method="POST" action="{{ route('staff.properties.approve', $property) }}">
                @csrf
                <button class="btn btn-primary" type="submit" onclick="return confirm('Approve this property? It will go live immediately.')">
                    Approve &amp; publish
                </button>
            </form>

            {{-- Reject Form --}}
            <form method="POST" action="{{ route('staff.properties.reject', $property) }}" style="display:flex; gap:8px; align-items:center;">
                @csrf
                <input type="text" name="reason" placeholder="Reason for rejection..." required maxlength="500"
                       style="height:38px; padding:0 12px; border:1px solid #ddd; border-radius:8px; background:#f1f4f8; font-size:12px; min-width: 250px;">
                <button class="btn btn-secondary" type="submit" style="color: #ba1a1a; border-color: #ba1a1a;">
                    Reject
                </button>
            </form>

        </div>
    </div>
@endif
@endsection