@extends('branch-manager.layouts.master')

@section('title', 'Edit Staff')

@section('content')
<div class="page-heading">
    <div class="eyebrow">Staff Management</div>
    <h1 class="page-title">Edit: {{ $staff->name }}</h1>
    <p class="page-description">Update this staff member's details.</p>
</div>

<div class="card" style="max-width: 600px;">
    <form method="POST" action="{{ route('branch-manager.staff.update', $staff) }}">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div class="alert small mb-4" style="padding: 1rem; border-radius: 0.5rem; background: #ffdad6; color: #ba1a1a;">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mb-3">
            <label class="form-label fw-bold small">Full Name</label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $staff->name) }}" required style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd;">
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold small">Email Address</label>
            <input type="email" name="email" class="form-control" value="{{ old('email', $staff->email) }}" required style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd;">
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold small">Role</label>
            <select name="role" class="form-control" required style="width: 100%; padding: 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd;">
                <option value="staff" {{ old('role', $staff->role->value) == 'staff' ? 'selected' : '' }}>Staff / Property Specialist</option>
                <option value="receptionist" {{ old('role', $staff->role->value) == 'receptionist' ? 'selected' : '' }}>Receptionist</option>
            </select>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="{{ route('branch-manager.staff.index') }}" class="btn btn-secondary ms-2">Cancel</a>
        </div>
    </form>
</div>
@endsection