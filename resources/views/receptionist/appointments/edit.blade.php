@extends('receptionist.layouts.master')

@section('title', 'Edit Appointment')

@section('content')
@php
    $label = 'display: block; font-size: 12px; font-weight: 700; margin-bottom: 4px;';
    $field = 'width: 100%; padding: 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd;';
    $group = 'margin-bottom: 1rem;';
@endphp

<div class="page-heading">
    <div class="eyebrow">Front Desk / Appointments</div>
    <h1 class="page-title">{{ $viewing->staff_id ? 'Edit Appointment' : 'Assign Staff' }}</h1>
    <p class="page-description">{{ $viewing->application->client->full_name }} · {{ $viewing->application->property->title }}</p>
</div>

<div class="card" style="max-width: 600px;">
    <form method="POST" action="{{ route('receptionist.appointments.update', $viewing) }}">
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
            <label style="{{ $label }}">Staff member</label>
            <select name="staff_id" required style="{{ $field }}">
                <option value="">Select a staff member</option>
                @foreach ($staffMembers as $staff)
                    <option value="{{ $staff->id }}" {{ (string) old('staff_id', $viewing->staff_id) === (string) $staff->id ? 'selected' : '' }}>
                        {{ $staff->user->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div style="{{ $group }}">
            <label style="{{ $label }}">Date and time</label>
            <input type="datetime-local" name="scheduled_at"
                   value="{{ old('scheduled_at', $viewing->scheduled_at->format('Y-m-d\TH:i')) }}" required style="{{ $field }}">
        </div>

        <div style="{{ $group }}">
            <label style="{{ $label }}">Notes (optional)</label>
            <textarea name="notes" rows="3" maxlength="500" style="{{ $field }}">{{ old('notes', $viewing->notes) }}</textarea>
        </div>

        <div style="display: flex; gap: 0.5rem;">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="{{ route('receptionist.appointments.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection