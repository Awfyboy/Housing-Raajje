@extends('receptionist.layouts.master')

@section('title', 'Edit Owner')

@section('content')
@php
    $label = 'display: block; font-size: 12px; font-weight: 700; margin-bottom: 4px;';
    $field = 'width: 100%; padding: 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd;';
    $group = 'margin-bottom: 1rem;';
@endphp

<div class="page-heading">
    <div class="eyebrow">Contact Directory / Property Owners</div>
    <h1 class="page-title">Edit: {{ $owner->user->name }}</h1>
    <p class="page-description">Update property owner's contact details.</p>
</div>

<div class="card" style="max-width: 600px;">
    <form method="POST" action="{{ route('receptionist.owners.update', $owner) }}">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div style="padding: 1rem; margin-bottom: 1.5rem; border-radius: 0.5rem; font-size: 12px; background: #ffdad6; color: #ba1a1a;">
                <ul style="margin: 0; padding-left: 1.25rem;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div style="{{ $group }}">
            <label style="{{ $label }}">Email Address</label>
            <input type="email" name="email" value="{{ old('email', $owner->user->email) }}" required style="{{ $field }}">
        </div>

        <div style="{{ $group }}">
            <label style="{{ $label }}">New Password</label>
            <input type="password" name="password" autocomplete="new-password" style="{{ $field }}">
            <div style="font-size: 12px; color: #71829e; margin-top: 4px;">Leave blank to keep the current password. Minimum 8 characters.</div>
        </div>

        <div style="{{ $group }}">
            <label style="{{ $label }}">Confirm New Password</label>
            <input type="password" name="password_confirmation" autocomplete="new-password" style="{{ $field }}">
        </div>

        <div style="border-top: 1px solid #eee; padding-top: 1rem; margin-top: 1rem;">
            <div style="{{ $group }}">
                <label style="{{ $label }}">Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $owner->user->phone) }}" style="{{ $field }}">
            </div>

            <div style="{{ $group }}">
                <label style="{{ $label }}">Address</label>
                <textarea name="address" rows="3" style="{{ $field }}">{{ old('address', $owner->address) }}</textarea>
            </div>

            <div style="{{ $group }}">
                <label style="{{ $label }}">National ID / Passport</label>
                <input type="text" name="national_id" value="{{ old('national_id', $owner->national_id) }}" pattern="A[0-9]{6}" title="Format: A###### (e.g., A123456)" style="{{ $field }}">
                <div style="font-size: 11px; color: #71829e; margin-top: 4px;">Format: A followed by 6 digits (e.g., A123456)</div>
            </div>

            <div style="{{ $group }}">
                <label style="{{ $label }}">Phone Verified</label>
                <select name="verified_phone" style="{{ $field }}">
                    <option value="0" {{ old('verified_phone', $owner->verified_phone) == 0 ? 'selected' : '' }}>No</option>
                    <option value="1" {{ old('verified_phone', $owner->verified_phone) == 1 ? 'selected' : '' }}>Yes</option>
                </select>
            </div>

            <div style="{{ $group }}">
                <label style="{{ $label }}">Bank Account</label>
                <input type="text" name="bank_account" value="{{ old('bank_account', $owner->bank_account) }}" style="{{ $field }}">
            </div>
        </div>

        <div style="margin-top: 1.5rem;">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="{{ route('receptionist.owners.show', $owner) }}" class="btn btn-secondary" style="margin-left: 0.5rem;">Cancel</a>
        </div>
    </form>
</div>
@endsection