@extends('staff.layouts.master')

@section('title', 'Application #' . $application->id)

@section('content')
<div class="page-heading">
    <div style="margin-bottom:8px;">
        <a href="{{ route('staff.applications.index') }}" style="color:#71829e; font-size:12px; text-decoration:none;">← Back to applications</a>
    </div>
    <div class="eyebrow">Client Management</div>
    <h1 class="page-title">Application #{{ $application->id }}</h1>
    <p class="page-description">Review details, viewing status, and make a decision.</p>
</div>

@if (session('status'))
    <div class="alert alert-success mb-4">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger mb-4">{{ session('error') }}</div>
@endif

{{-- Property details --}}
@if ($application->property)
    <div class="card" style="margin-bottom:16px; padding:18px 20px;">
        <div style="font-size:15px; color:#151e32; margin-bottom:12px;">Property Details</div>

        <div style="font-size:13px; color:#151e32; margin-bottom:14px; font-weight:700;">{{ $application->property->title }}</div>

        <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Branch</div>
        <div style="font-size:13px; color:#151e32; margin:2px 0 12px;">{{ $application->property->branch?->name ?? 'Unassigned' }}</div>

        <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Bedrooms</div>
        <div style="font-size:13px; color:#151e32; margin:2px 0 12px;">{{ $application->property->bedrooms ?? '—' }}</div>

        <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Bathrooms</div>
        <div style="font-size:13px; color:#151e32; margin:2px 0 12px;">{{ $application->property->bathrooms ?? '—' }}</div>

        <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Type</div>
        <div style="font-size:13px; color:#151e32; margin:2px 0 12px; text-transform:capitalize;">{{ $application->property->property_type }}</div>

        <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Monthly Rent</div>
        <div style="font-size:13px; color:#151e32; margin:2px 0 12px;">MVR {{ number_format((float) $application->property->monthly_rent, 2) }}</div>

        <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Address</div>
        <div style="font-size:13px; color:#151e32; margin:2px 0 0;">{{ $application->property->address }} · {{ $application->property->location }}</div>
    </div>
@endif

{{-- Client details --}}
@if ($application->client)
    <div class="card" style="margin-bottom:16px; padding:18px 20px;">
        <div style="font-size:15px; color:#151e32; margin-bottom:12px;">Client Information</div>

        <div style="font-size:13px; color:#151e32; line-height:1.8;">
            <div>{{ $application->client->user->name ?? 'Unknown Client' }}</div>
            <div>{{ $application->client->user->email ?? '' }}</div>
            @if ($application->client->user->phone)
                <div>{{ $application->client->user->phone }}</div>
            @endif
        </div>

        <div style="margin-top:16px;">
            <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Maximum Rent</div>
            <div style="font-size:13px; color:#151e32; margin:2px 0 12px;">
                {{ $application->client->maximum_rent ? 'MVR ' . number_format((float) $application->client->maximum_rent, 2) : '—' }}
            </div>
            <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Preferred Location</div>
            <div style="font-size:13px; color:#151e32; margin:2px 0 12px;">{{ $application->client->preferred_location ?? '—' }}</div>
            <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Preferred Rooms</div>
            <div style="font-size:13px; color:#151e32; margin:2px 0 12px;">{{ $application->client->preferred_rooms ?? '—' }}</div>
        </div>
    </div>
@endif

{{-- Viewing & feedback --}}
<div class="card" style="margin-bottom:16px; padding:18px 20px;">
    <div style="font-size:15px; color:#151e32; margin-bottom:12px;">Viewing Status</div>

    @if ($viewing)
        <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Status</div>
        <div style="font-size:13px; color:#151e32; margin:2px 0 12px; text-transform:capitalize;">{{ $viewing->status }}</div>

        <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Scheduled At</div>
        <div style="font-size:13px; color:#151e32; margin:2px 0 12px;">
            {{ \Carbon\Carbon::parse($viewing->scheduled_at)->format('d M Y, H:i') }}
        </div>

        @if (!empty($viewing->notes))
            <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Notes</div>
            <div style="font-size:13px; color:#151e32; margin:2px 0 12px; white-space:pre-wrap;">{{ $viewing->notes }}</div>
        @endif

        @if ($feedback)
            <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Client Feedback</div>
            <div style="font-size:13px; color:#151e32; margin:2px 0 6px;">
                Rating: {{ $feedback->rating ?? '—' }} · Interested: {{ $feedback->interested ? 'Yes' : 'No' }}
            </div>
            @if ($feedback->comments)
                <div style="font-size:13px; color:#151e32; white-space:pre-wrap;">{{ $feedback->comments }}</div>
            @endif
        @endif
    @else
        <p style="font-size:13px; color:#71829e; margin:0;">
            No viewing has been logged yet. Schedule a viewing (with the client or staff-only inspection) before approving.
        </p>
    @endif
</div>

{{-- Application info / decision outcome --}}
<div class="card" style="margin-bottom:16px; padding:18px 20px;">
    <div style="font-size:15px; color:#151e32; margin-bottom:12px;">Application</div>

    <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Status</div>
    <div style="font-size:13px; color:#151e32; margin:2px 0 12px; text-transform:capitalize;">{{ str_replace('_', ' ', $application->status) }}</div>

    <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Submitted</div>
    <div style="font-size:13px; color:#151e32; margin:2px 0 12px;">
        {{ optional($application->submitted_at)->format('d M Y, H:i') ?? '—' }}
    </div>

    @if ($application->message)
        <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Client Message</div>
        <div style="font-size:13px; color:#151e32; margin:2px 0 12px; white-space:pre-wrap;">{{ $application->message }}</div>
    @endif

    @if ($application->reviewed_at)
        <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Reviewed</div>
        <div style="font-size:13px; color:#151e32; margin:2px 0 12px;">
            {{ optional($application->reviewed_at)->format('d M Y, H:i') }}
            @if ($application->reviewer) · {{ $application->reviewer->name }} @endif
        </div>
    @endif

    @if ($application->status === 'rejected' && $application->rejection_reason)
        <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Rejection Reason</div>
        <div style="font-size:13px; color:#ba1a1a; margin:2px 0 0; white-space:pre-wrap;">{{ $application->rejection_reason }}</div>
    @endif
</div>
{{-- Lease action: shown once the application is approved --}}
@if ($application->status === 'approved')
    @php
        $existingLease = \App\Models\Entity\Lease::where('application_id', $application->id)->first();
    @endphp

    @if (!$existingLease)
        <div class="card" style="margin-bottom:16px; padding:18px 20px; border-left:4px solid #33825a;">
            <div style="font-size:15px; color:#151e32; margin-bottom:8px;">Application Approved</div>
            <p style="font-size:13px; color:#71829e; margin-bottom:12px;">
                This application is approved and ready for a lease agreement to be generated and sent for signatures.
            </p>
            <a href="{{ route('staff.leases.create', ['application' => $application->id]) }}"
               class="btn btn-primary" style="padding:0.45rem 0.9rem; font-size:12px;">
                Create Lease Agreement →
            </a>
        </div>
    @else
        <div class="card" style="margin-bottom:16px; padding:18px 20px; border-left:4px solid #33825a;">
            <div style="font-size:15px; color:#151e32; margin-bottom:8px;">Lease Agreement</div>
            <p style="font-size:13px; color:#71829e; margin-bottom:12px;">
                Lease <strong>{{ $existingLease->lease_number }}</strong>
                ({{ str_replace('_', ' ', $existingLease->status) }}) has been created for this application.
            </p>
            <a href="{{ route('staff.leases.show', $existingLease) }}"
               class="btn btn-primary" style="padding:0.45rem 0.9rem; font-size:12px;">
                View Lease Agreement →
            </a>
        </div>
    @endif
@endif
{{-- Decision panel (only while pending) --}}
@if ($application->status === 'pending')
    <div class="card" style="margin-bottom:16px; padding:18px 20px;">
        <div style="font-size:15px; color:#151e32; margin-bottom:12px;">Decision</div>

        @if (!$canApprove)
            <p style="font-size:13px; color:#b45309; margin-bottom:12px;">
                @if (!$viewing)
                    No viewing has been logged yet. Schedule and complete a viewing (with the client or staff-only inspection) before approving.
                @else
                    Viewing is currently <strong>{{ $viewing->status }}</strong>. Complete the viewing before approving.
                @endif
            </p>
        @endif

        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-start;">
            {{-- Approve --}}
            <form method="POST" action="{{ route('staff.applications.approve', $application) }}">
                @csrf
                <button type="submit" class="btn btn-primary"
                        {{ $canApprove ? '' : 'disabled' }}
                        style="padding: 0.45rem 0.9rem; font-size: 12px; {{ $canApprove ? '' : 'opacity: 0.4; cursor: not-allowed;' }}">
                    Approve Application
                </button>
            </form>

            {{-- Reject with optional notes --}}
            <form method="POST" action="{{ route('staff.applications.reject', $application) }}" style="flex:1; min-width:260px;">
                @csrf
                <input type="text" name="rejection_reason" placeholder="Optional rejection reason for the client..."
                       class="form-control" style="width:100%; padding:0.5rem 0.75rem; border-radius:0.5rem; border:1px solid #ddd; font-size:12px;">
                <button type="submit" class="btn btn-secondary"
                        style="margin-top:8px; padding:0.45rem 0.9rem; font-size:12px; color:#ba1a1a;">
                    Reject Application
                </button>
            </form>
        </div>
    </div>
@endif
@endsection