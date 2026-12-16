@extends('receptionist.layouts.master')

@section('title', 'Owner Profile')

@section('content')
@php
    $label = 'font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700; margin-bottom: 2px;';
    $value = 'color: #151e32; font-weight: 600;';

    // Show only the last 4 characters of the bank account, the rest as dots
    $bank = $owner->bank_account;
    $maskedBank = $bank
        ? (strlen($bank) > 4 ? str_repeat('•', strlen($bank) - 4) . substr($bank, -4) : str_repeat('•', strlen($bank)))
        : '—';
@endphp

<div class="page-heading" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
    <div>
        <div class="eyebrow">Contact Directory / Property Owners</div>
        <h1 class="page-title">{{ $owner->user->name }}</h1>
        <p class="page-description">Basic property owner profile.</p>
    </div>
    <div style="display: flex; gap: 0.5rem;">
        <a href="{{ route('receptionist.owners.index') }}" class="btn btn-secondary">Back</a>
        <a href="{{ route('receptionist.owners.edit', $owner) }}" class="btn btn-primary">Edit</a>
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
            <div style="{{ $value }}">{{ $owner->user->email }}</div>
        </div>
        <div>
            <div style="{{ $label }}">Phone</div>
            <div style="{{ $value }}">{{ $owner->user->phone ?? '—' }}</div>
        </div>
        <div>
            <div style="{{ $label }}">Status</div>
            <div style="{{ $value }}">{{ ucfirst($owner->user->status) }}</div>
        </div>
        <div>
            <div style="{{ $label }}">National ID</div>
            <div style="{{ $value }}">{{ $owner->national_id ?? '—' }}</div>
        </div>
        <div>
            <div style="{{ $label }}">Bank Account</div>
            <div style="{{ $value }}">{{ $maskedBank }}</div>
        </div>
        <div>
            <div style="{{ $label }}">Phone Verified</div>
            <div style="{{ $value }}">{{ $owner->verified_phone ? 'Yes' : 'No' }}</div>
        </div>
        <div style="grid-column: 1 / -1;">
            <div style="{{ $label }}">Address</div>
            <div style="{{ $value }}">{{ $owner->address ?? '—' }}</div>
        </div>
    </div>
</div>
@endsection