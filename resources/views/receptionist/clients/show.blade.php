@extends('receptionist.layouts.master')

@section('title', 'Client Profile')

@section('content')
@php
    $label = 'font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700; margin-bottom: 2px;';
    $value = 'color: #151e32; font-weight: 600;';
@endphp

<div class="page-heading" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
    <div>
        <div class="eyebrow">Contact Directory / Clients</div>
        <h1 class="page-title">{{ $client->full_name }}</h1>
        <p class="page-description">Basic client profile.</p>
    </div>
    <div style="display: flex; gap: 0.5rem;">
        <a href="{{ route('receptionist.clients.index') }}" class="btn btn-secondary">Back</a>
        <a href="{{ route('receptionist.clients.edit', $client) }}" class="btn btn-primary">Edit</a>
    </div>
</div>

@if (session('status'))
    <div style="padding: 1rem; margin-bottom: 1.5rem; border-radius: 0.5rem; font-size: 12px; background: #e5f5ec; color: #33825a; border: 1px solid #46a773;">
        ✅ {{ session('status') }}
    </div>
@endif

<div class="card" style="max-width: 720px;">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
        <div>
            <div style="{{ $label }}">Email</div>
            <div style="{{ $value }}">{{ $client->user->email }}</div>
        </div>
        <div>
            <div style="{{ $label }}">Phone</div>
            <div style="{{ $value }}">{{ $client->phone ?? $client->user->phone ?? '—' }}</div>
        </div>
        <div>
            <div style="{{ $label }}">Status</div>
            <div style="{{ $value }}">{{ ucfirst($client->user->status) }}</div>
        </div>
        <div>
            <div style="{{ $label }}">Gender</div>
            <div style="{{ $value }}">{{ $client->gender ? ucfirst($client->gender) : '—' }}</div>
        </div>
        <div>
            <div style="{{ $label }}">Date of Birth</div>
            <div style="{{ $value }}">{{ $client->date_of_birth?->format('M d, Y') ?? '—' }}</div>
        </div>
        <div>
            <div style="{{ $label }}">Maximum Monthly Rent</div>
            <div style="{{ $value }}">{{ $client->maximum_rent ? 'MVR ' . number_format($client->maximum_rent, 2) : '—' }}</div>
        </div>
        <div>
            <div style="{{ $label }}">Preferred Location</div>
            <div style="{{ $value }}">{{ $client->preferred_location ?? '—' }}</div>
        </div>
        <div>
            <div style="{{ $label }}">Preferred Rooms</div>
            <div style="{{ $value }}">{{ $client->preferred_rooms ?? '—' }}</div>
        </div>
        <div>
            <div style="{{ $label }}">Preferred Lease</div>
            <div style="{{ $value }}">{{ $client->preferred_lease ? $client->preferred_lease . ' months' : '—' }}</div>
        </div>
    </div>
</div>
@endsection