@extends('receptionist.layouts.master')

@section('title', 'Edit Client')

@section('content')
@php
    $label = 'display: block; font-size: 12px; font-weight: 700; margin-bottom: 4px;';
    $field = 'width: 100%; padding: 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd;';
    $group = 'margin-bottom: 1rem;';
@endphp

<div class="page-heading">
    <div class="eyebrow">Contact Directory / Clients</div>
    <h1 class="page-title">Edit: {{ $client->full_name }}</h1>
    <p class="page-description">Update client's contact details and rental preferences.</p>
</div>

<div class="card" style="max-width: 600px;">
    <form method="POST" action="{{ route('receptionist.clients.update', $client) }}">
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
            <input type="email" name="email" value="{{ old('email', $client->user->email) }}" required style="{{ $field }}">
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
                <input type="text" name="phone" value="{{ old('phone', $client->phone ?? $client->user->phone) }}" style="{{ $field }}">
            </div>

            <div style="{{ $group }}">
                <label style="{{ $label }}">Gender</label>
                <select name="gender" style="{{ $field }}">
                    <option value="">—</option>
                    @foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $value => $text)
                        <option value="{{ $value }}" {{ old('gender', $client->gender) === $value ? 'selected' : '' }}>{{ $text }}</option>
                    @endforeach
                </select>
            </div>

            <div style="{{ $group }}">
                <label style="{{ $label }}">Date of Birth</label>
                <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $client->date_of_birth?->format('Y-m-d')) }}" style="{{ $field }}">
            </div>

            <div style="{{ $group }}">
                <label style="{{ $label }}">Maximum Monthly Rent (MVR)</label>
                <input type="number" name="maximum_rent" min="0" step="0.01" value="{{ old('maximum_rent', $client->maximum_rent) }}" style="{{ $field }}">
            </div>

            <div style="{{ $group }}">
                <label style="{{ $label }}">Preferred Location</label>
                <select name="preferred_location" style="{{ $field }}">
                    <option value="">â€”</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->value }}" {{ old('preferred_location', $client->preferred_location) === $location->value ? 'selected' : '' }}>{{ $location->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div style="{{ $group }}">
                <label style="{{ $label }}">Preferred Rooms</label>
                <input type="number" name="preferred_rooms" min="1" value="{{ old('preferred_rooms', $client->preferred_rooms) }}" style="{{ $field }}">
            </div>

            <div style="{{ $group }}">
                <label style="{{ $label }}">Preferred Lease (months)</label>
                <input type="number" name="preferred_lease" min="1" value="{{ old('preferred_lease', $client->preferred_lease) }}" style="{{ $field }}">
            </div>
        </div>

        <div style="margin-top: 1.5rem;">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="{{ route('receptionist.clients.show', $client) }}" class="btn btn-secondary" style="margin-left: 0.5rem;">Cancel</a>
        </div>
    </form>
</div>
@endsection