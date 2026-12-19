@extends('staff.layouts.master')

@section('title', 'Client Details')

@section('content')
<div class="page-heading">
    <div style="margin-bottom:8px;">
        <a href="{{ route('staff.clients.index') }}" style="color:#71829e; font-size:12px; text-decoration:none;">← Back to clients</a>
    </div>
    <div class="eyebrow">Management</div>
    <h1 class="page-title">{{ $client->full_name ?? $client->user->name }}</h1>
    <p class="page-description">Read-only client profile and lease history.</p>
</div>

<div class="card" style="margin-bottom:16px; padding:18px 20px;">
    <div style="font-size:15px; color:#151e32; margin-bottom:12px;">Client Information</div>

    <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Email</div>
    <div style="font-size:13px; color:#151e32; margin:2px 0 12px;">{{ $client->user->email ?? '—' }}</div>

    <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Phone</div>
    <div style="font-size:13px; color:#151e32; margin:2px 0 12px;">{{ $client->phone ?? $client->user->phone ?? '—' }}</div>

    <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Maximum Rent</div>
    <div style="font-size:13px; color:#151e32; margin:2px 0 12px;">
        {{ $client->maximum_rent ? 'MVR ' . number_format((float) $client->maximum_rent, 2) : '—' }}
    </div>

    <div style="font-size:11px; color:#71829e; text-transform:uppercase; font-weight:700;">Preferred Location / Rooms</div>
    <div style="font-size:13px; color:#151e32; margin:2px 0 0;">
        {{ $client->preferred_location ?? 'Any' }} · {{ $client->preferred_rooms ?? 'Any' }} beds
    </div>
</div>

<div class="card" style="margin-bottom:16px; padding:18px 20px;">
    <div style="font-size:15px; color:#151e32; margin-bottom:12px;">Leases</div>
    @forelse($leases as $lease)
        <div style="border-bottom:1px solid #f1f4f8; padding:8px 0;">
            <div style="font-weight:600; color:#151e32;">{{ $lease->lease_number }} — {{ $lease->property_title }}</div>
            <div style="font-size:12px; color:#71829e;">
                {{ $lease->status }} · {{ $lease->start_date }} to {{ $lease->end_date }} · MVR {{ number_format((float) $lease->monthly_rent, 0) }}/mo
            </div>
        </div>
    @empty
        <p style="font-size:13px; color:#71829e; margin:0;">No leases recorded for this client.</p>
    @endforelse
</div>

<div class="card" style="padding:18px 20px;">
    <div style="font-size:15px; color:#151e32; margin-bottom:12px;">Applications</div>
    @forelse($applications as $app)
        <div style="border-bottom:1px solid #f1f4f8; padding:8px 0;">
            <div style="font-weight:600; color:#151e32;">{{ $app->property_title }}</div>
            <div style="font-size:12px; color:#71829e;">{{ $app->status }} · {{ $app->submitted_at }}</div>
        </div>
    @empty
        <p style="font-size:13px; color:#71829e; margin:0;">No applications submitted.</p>
    @endforelse
</div>
@endsection