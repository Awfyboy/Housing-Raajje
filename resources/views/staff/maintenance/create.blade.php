@extends('staff.layouts.master')

@section('title', 'New Maintenance Request')

@section('content')
<style>
    .mnt-card {
        background: #fff;
        border: 1px solid #e6ecf3;
        border-radius: 14px;
        padding: 24px 24px 20px;
        box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
    }
    .mnt-section-title {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: #71829e;
        margin-bottom: 16px;
    }
    .mnt-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px 18px;
    }
    .mnt-span-2 { grid-column: 1 / -1; }
    .mnt-field { display: flex; flex-direction: column; min-width: 0; }
    .mnt-label {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .05em;
        text-transform: uppercase;
        color: #4a5568;
        margin-bottom: 6px;
    }
    .mnt-optional {
        font-weight: 600;
        text-transform: none;
        letter-spacing: 0;
        color: #a0aec0;
    }
    .mnt-input {
        width: 100%;
        height: 42px;
        padding: 0 12px;
        border: 1px solid #d7e0ec;
        border-radius: 9px;
        background: #fff;
        color: #151e32;
        font-size: 13px;
        font-family: inherit;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    select.mnt-input {
        padding-right: 32px; /* room for the native arrow */
    }
    .mnt-textarea {
        height: auto;
        min-height: 130px;
        padding: 12px;
        line-height: 1.6;
        resize: vertical;
    }
    .mnt-input:focus {
        outline: none;
        border-color: #111827;
        box-shadow: 0 0 0 3px rgba(17, 24, 39, .08);
    }
    .mnt-input::placeholder { color: #a0aec0; }
    .mnt-hint {
        margin-top: 6px;
        font-size: 11px;
        color: #71829e;
    }
    .mnt-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 22px;
        padding-top: 18px;
        border-top: 1px solid #eef2f7;
    }
    @media (max-width: 700px) {
        .mnt-grid { grid-template-columns: 1fr; }
        .mnt-actions { justify-content: stretch; }
        .mnt-actions .btn { flex: 1 1 auto; text-align: center; }
    }
</style>

<div class="page-heading">
    <div class="mb-3">
        <a href="{{ route('staff.maintenance.index') }}" class="btn btn-secondary px-3 py-2 rounded-pill fw-bold" style="font-size: 0.875rem;">
            ← Back to Maintenance
        </a>
    </div>
    <div class="eyebrow">Operations</div>
    <h1 class="page-title">New Maintenance Request</h1>
    <p class="page-description">Log a maintenance issue on a property. The request becomes visible to the property owner.</p>
</div>

@if ($errors->any())
    <div class="alert alert-danger mb-4">
        <ul style="margin: 0; padding-left: 1.2rem;">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="mnt-card">
    <form method="POST" action="{{ route('staff.maintenance.store') }}">
        @csrf

        <div class="mnt-section-title">Request details</div>

        <div class="mnt-grid">
            {{-- Property (full width) --}}
            <div class="mnt-field mnt-span-2">
                <label class="mnt-label" for="property_id">Property</label>
                <select id="property_id" name="property_id" class="mnt-input" required>
                    <option value="">Select a property…</option>
                    @foreach ($properties as $property)
                        <option value="{{ $property->id }}"
                            {{ (old('property_id') == $property->id || $selectedPropertyId == $property->id) ? 'selected' : '' }}>
                            {{ $property->title }} — {{ $property->location }}
                            @if ($property->owner->user ?? null)
                                (Owner: {{ $property->owner->user->name }})
                            @endif
                        </option>
                    @endforeach
                </select>
                <div class="mnt-hint">Only properties in your branch are listed.</div>
            </div>

            {{-- Priority --}}
            <div class="mnt-field">
                <label class="mnt-label" for="priority">Priority</label>
                <select id="priority" name="priority" class="mnt-input" required>
                    @foreach (['low', 'medium', 'high', 'urgent'] as $p)
                        <option value="{{ $p }}" {{ old('priority', 'medium') === $p ? 'selected' : '' }}>{{ ucfirst($p) }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Assigned staff --}}
            <div class="mnt-field">
                <label class="mnt-label" for="assigned_staff_id">
                    Assigned staff <span class="mnt-optional">(optional)</span>
                </label>
                <select id="assigned_staff_id" name="assigned_staff_id" class="mnt-input">
                    <option value="">Unassigned</option>
                    @foreach ($staffMembers as $member)
                        <option value="{{ $member->id }}" {{ old('assigned_staff_id') == $member->id ? 'selected' : '' }}>
                            {{ $member->user->name }} ({{ $member->employee_number }})
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Title --}}
            <div class="mnt-field mnt-span-2">
                <label class="mnt-label" for="title">Title</label>
                <input id="title" type="text" name="title" value="{{ old('title') }}" class="mnt-input"
                       required maxlength="255" placeholder="e.g. Leaking kitchen tap">
            </div>

            {{-- Description --}}
            <div class="mnt-field mnt-span-2">
                <label class="mnt-label" for="description">Description</label>
                <textarea id="description" name="description" class="mnt-input mnt-textarea" required
                          placeholder="Describe the issue in detail. Include access notes or urgency context.">{{ old('description') }}</textarea>
            </div>
        </div>

        <div class="mnt-actions">
            <a href="{{ route('staff.maintenance.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Create Maintenance Request</button>
        </div>
    </form>
</div>
@endsection