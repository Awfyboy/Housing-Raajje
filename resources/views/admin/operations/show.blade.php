@extends('admin.layouts.master')

@section('title', $title ?? 'Operations')

@section('content')
    <div class="page-heading">
        @if (!empty($backUrl))
            <div style="margin-bottom:8px;">
                <a href="{{ $backUrl }}" style="color:var(--text-muted); font-size:12px; text-decoration:none;">
                    ← {{ $backLabel ?? 'Back' }}
                </a>
            </div>
        @endif
        <span class="eyebrow">{{ $eyebrow ?? 'Operations Oversight' }}</span>
        <h1 class="page-title">{{ $title ?? '' }}</h1>
        @if (!empty($description))
            <p class="page-description">{{ $description }}</p>
        @endif
    </div>

    @if (session('success'))
        <div class="card" style="margin-bottom:18px; border-left:4px solid var(--success); padding:12px 18px;">
            <span style="color:var(--success); font-weight:700;">{{ session('success') }}</span>
        </div>
    @endif
    @if (session('error'))
        <div class="card" style="margin-bottom:18px; border-left:4px solid var(--danger); padding:12px 18px;">
            <span style="color:var(--danger); font-weight:700;">{{ session('error') }}</span>
        </div>
    @endif

    @switch($operationType ?? null)

    {{-- APPLICATION --}}
    @case('application')
            @php $application = $record; @endphp

            {{-- Application Overview --}}
            <div class="card" style="margin-bottom:16px; padding:18px 20px;">
                <div style="font-size:15px; color:var(--text-primary); margin-bottom:12px;">Application Overview</div>

                <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; font-weight:800; letter-spacing:.08em; font-family:'Manrope',sans-serif;">Status</div>
                <div style="margin:4px 0 14px;">
                    @php
                        $statusClass = match ($application->status) {
                            'approved'  => 'status-success',
                            'pending'   => 'status-warning',
                            'rejected'  => 'status-neutral',
                            'withdrawn' => 'status-neutral',
                            default     => 'status-neutral',
                        };
                    @endphp
                    <span class="status {{ $statusClass }}">
                        <span class="status-dot"></span>{{ str_replace('_', ' ', $application->status) }}
                    </span>
                </div>

                <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; font-weight:800; letter-spacing:.08em; font-family:'Manrope',sans-serif;">Submitted</div>
                <div style="font-size:13px; color:var(--text-primary); margin:4px 0 14px;">
                    {{ optional($application->submitted_at)->format('d M Y, H:i') ?? '—' }}
                </div>

                <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; font-weight:800; letter-spacing:.08em; font-family:'Manrope',sans-serif;">Client Message</div>
                <div style="font-size:13px; color:var(--text-body); margin-top:4px; line-height:1.6; white-space:pre-wrap;">
                    {{ $application->message ?: 'No message provided.' }}
                </div>

                @if ($application->status === 'rejected' && $application->rejection_reason)
                    <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; font-weight:800; letter-spacing:.08em; font-family:'Manrope',sans-serif; margin-top:14px;">Rejection Reason</div>
                    <div style="font-size:13px; color:var(--danger); margin-top:4px; line-height:1.6; white-space:pre-wrap;">
                        {{ $application->rejection_reason }}
                    </div>
                @endif
            </div>

            {{-- Property Details --}}
            @if ($application->property)
                <div class="card" style="margin-bottom:16px; padding:18px 20px;">
                    <div style="font-size:15px; color:var(--text-primary); margin-bottom:12px;">Property Details</div>

                    <div style="font-size:13px; color:var(--text-primary); margin-bottom:14px;">
                        {{ $application->property->title }}
                    </div>

                    <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; font-weight:800; letter-spacing:.08em; font-family:'Manrope',sans-serif;">Branch</div>
                    <div style="font-size:13px; color:var(--text-primary); margin:2px 0 12px;">
                        {{ $application->property->branch?->name ?? 'Unassigned' }}
                    </div>

                    <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; font-weight:800; letter-spacing:.08em; font-family:'Manrope',sans-serif;">Bedrooms</div>
                    <div style="font-size:13px; color:var(--text-primary); margin:2px 0 12px;">{{ $application->property->bedrooms ?? '—' }}</div>

                    <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; font-weight:800; letter-spacing:.08em; font-family:'Manrope',sans-serif;">Bathrooms</div>
                    <div style="font-size:13px; color:var(--text-primary); margin:2px 0 12px;">{{ $application->property->bathrooms ?? '—' }}</div>

                    <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; font-weight:800; letter-spacing:.08em; font-family:'Manrope',sans-serif;">Type</div>
                    <div style="font-size:13px; color:var(--text-primary); margin:2px 0 12px; text-transform:capitalize;">{{ $application->property->property_type }}</div>

                    <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; font-weight:800; letter-spacing:.08em; font-family:'Manrope',sans-serif;">Monthly Rent</div>
                    <div style="font-size:13px; color:var(--text-primary); margin:2px 0 0;">MVR {{ number_format((float) $application->property->monthly_rent, 2) }}</div>
                </div>
            @endif

            {{-- Client Information --}}
            @if ($application->client)
                <div class="card" style="margin-bottom:16px; padding:18px 20px;">
                    <div style="font-size:15px; color:var(--text-primary); margin-bottom:12px;">Client Information</div>

                    <div style="font-size:13px; color:var(--text-primary); line-height:1.8;">
                        <div>{{ $application->client->user->name ?? 'Unknown Client' }}</div>
                        <div>{{ $application->client->user->email ?? '' }}</div>
                        @if ($application->client->user->phone)
                            <div>{{ $application->client->user->phone }}</div>
                        @endif
                    </div>

                    <div style="margin-top:16px;">
                        <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; font-weight:800; letter-spacing:.08em; font-family:'Manrope',sans-serif;">Maximum Rent</div>
                        <div style="font-size:13px; color:var(--text-primary); margin:2px 0 12px;">
                            {{ $application->client->maximum_rent ? 'MVR ' . number_format((float) $application->client->maximum_rent, 2) : '—' }}
                        </div>

                        <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; font-weight:800; letter-spacing:.08em; font-family:'Manrope',sans-serif;">Preferred Location</div>
                        <div style="font-size:13px; color:var(--text-primary); margin:2px 0 12px;">{{ $application->client->preferred_location ?? '—' }}</div>

                        <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; font-weight:800; letter-spacing:.08em; font-family:'Manrope',sans-serif;">Preferred Rooms</div>
                        <div style="font-size:13px; color:var(--text-primary); margin:2px 0 12px;">{{ $application->client->preferred_rooms ?? '—' }}</div>

                        <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; font-weight:800; letter-spacing:.08em; font-family:'Manrope',sans-serif;">Preferred Lease</div>
                        <div style="font-size:13px; color:var(--text-primary); margin:2px 0 0;">
                            {{ $application->client->preferred_lease ? $application->client->preferred_lease . ' months' : '—' }}
                        </div>
                    </div>
                </div>
            @endif

            {{-- Location & Details --}}
            @if ($application->property)
                <div class="card" style="margin-bottom:0; padding:18px 20px;">
                    <div style="font-size:15px; color:var(--text-primary); margin-bottom:12px;">Location &amp; Details</div>

                    <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; font-weight:800; letter-spacing:.08em; font-family:'Manrope',sans-serif;">Address</div>
                    <div style="font-size:13px; color:var(--text-primary); margin:2px 0 12px;">{{ $application->property->address ?? '—' }}</div>

                    <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; font-weight:800; letter-spacing:.08em; font-family:'Manrope',sans-serif;">Island / Location</div>
                    <div style="font-size:13px; color:var(--text-primary); margin:2px 0 12px;">{{ $application->property->location ?? '—' }}</div>

                    <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; font-weight:800; letter-spacing:.08em; font-family:'Manrope',sans-serif;">Description</div>
                    <div style="font-size:13px; color:var(--text-primary); margin:2px 0 0; line-height:1.6; white-space:pre-wrap;">
                        {{ $application->property->description ?? '—' }}
                    </div>
                </div>
            @endif
        @break

    {{--  LEASE --}}
    @case('lease')
        <div class="card">
            <div class="card-heading"><h2 class="card-title">Lease</h2></div>
            <div style="padding: 16px 18px; color: #71829e; font-size: 13px;">
                Lease detail view will be rendered here once the module is built.
            </div>
        </div>
        @break

    {{--  VIEWING --}}
    @case('viewing')
        <div class="card">
            <div class="card-heading"><h2 class="card-title">Viewing</h2></div>
            <div style="padding: 16px 18px; color: #71829e; font-size: 13px;">
                Viewing detail view will be rendered here once the module is built.
            </div>
        </div>
        @break

    {{-- MAINTENANCE --}}
    @case('maintenance')
        <div class="card">
            <div class="card-heading"><h2 class="card-title">Maintenance Request</h2></div>
            <div style="padding: 16px 18px; color: #71829e; font-size: 13px;">
                Maintenance detail view will be rendered here once the module is built.
            </div>
        </div>
        @break

    @default
        <div class="card">
            <div style="padding: 2rem; text-align: center; color: #a0aec0;">
                Unknown operation type.
            </div>
        </div>
@endswitch
@endsection