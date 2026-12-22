@extends('auth.layouts.master')

@section('title', 'Register')

@section('content')
<div class="auth-card">
    <div class="text-center mb-4">
        <h2 class="font-display">Create Your Account</h2>
        <p class="text-muted">Join Housing 4 Raajje to find or list properties.</p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger small">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}">
        @csrf

        {{-- ROLE SELECTION --}}
        <div class="mb-4">
            <label class="form-label fw-bold small">Register as</label>

            <div class="form-check">
                <input class="form-check-input" type="radio" name="role" id="role_client"
                       value="client" {{ old('role', 'client') === 'client' ? 'checked' : '' }}>
                <label class="form-check-label" for="role_client">Tenant</label>
            </div>

            <div class="form-check">
                <input class="form-check-input" type="radio" name="role" id="role_owner"
                       value="property_owner" {{ old('role') === 'property_owner' ? 'checked' : '' }}>
                <label class="form-check-label" for="role_owner">Property Owner</label>
            </div>

            @error('role')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        {{-- MANDATORY FIELDS FOR BOTH ROLES --}}
        <div class="mb-3">
            <label for="name" class="form-label fw-bold small">
                Full Name <span class="required-mark">*</span>
            </label>
            <input type="text" class="form-control @error('name') is-invalid @enderror"
                id="name" name="name" value="{{ old('name') }}" required autofocus>
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label fw-bold small">
                Email Address <span class="required-mark">*</span>
            </label>
            <input type="email" class="form-control @error('email') is-invalid @enderror"
                id="email" name="email" value="{{ old('email') }}" required>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label fw-bold small">
                Password <span class="required-mark">*</span>
            </label>
            <input type="password" class="form-control @error('password') is-invalid @enderror"
                id="password" name="password" required>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="form-label fw-bold small">
                Confirm Password <span class="required-mark">*</span>
            </label>
            <input type="password" class="form-control" id="password_confirmation"
                name="password_confirmation" required>
        </div>

        {{-- TENANT (CLIENT) OPTIONAL FIELDS --}}
        <div id="client-fields" class="border-top pt-3 mt-3 mb-3" style="display: none;">
            <h6 class="font-display mb-3">Tenant Preferences <span class="text-muted small fw-normal">(optional)</span></h6>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold small">Gender</label>
                    <select name="gender" class="form-control @error('gender') is-invalid @enderror">
                        <option value="">Select...</option>
                        <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Male</option>
                        <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Female</option>
                        <option value="other" {{ old('gender') === 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                    @error('gender')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold small">Date of Birth</label>
                    <input type="date" name="date_of_birth"
                           class="form-control @error('date_of_birth') is-invalid @enderror"
                           value="{{ old('date_of_birth') }}">
                    @error('date_of_birth')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold small">Phone Number</label>
                <input type="text" name="phone"
                       class="form-control @error('phone') is-invalid @enderror"
                       value="{{ old('phone') }}">
                @error('phone')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold small">Maximum Rent (MVR)</label>
                <input type="number" name="maximum_rent"
                       class="form-control @error('maximum_rent') is-invalid @enderror"
                       value="{{ old('maximum_rent') }}">
                @error('maximum_rent')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold small">Preferred Location</label>
                <input type="text" name="preferred_location"
                       class="form-control @error('preferred_location') is-invalid @enderror"
                       value="{{ old('preferred_location') }}">
                @error('preferred_location')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="row g-3">
                <div class="col-6 mb-3">
                    <label class="form-label fw-bold small">Preferred Rooms</label>
                    <input type="number" name="preferred_rooms"
                        class="form-control @error('preferred_rooms') is-invalid @enderror"
                        value="{{ old('preferred_rooms') }}" placeholder="e.g., 3">
                    @error('preferred_rooms')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label fw-bold small">Preferred Lease (Months)</label>
                    <input type="number" name="preferred_lease"
                        class="form-control @error('preferred_lease') is-invalid @enderror"
                        value="{{ old('preferred_lease') }}" placeholder="e.g., 12">
                    @error('preferred_lease')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        {{-- PROPERTY OWNER OPTIONAL FIELDS --}}
        <div id="owner-fields" class="border-top pt-3 mt-3 mb-3" style="display: none;">
            <h6 class="font-display mb-3">Property Owner Details <span class="text-muted small fw-normal">(optional)</span></h6>

            <div class="mb-3">
                <label class="form-label fw-bold small">National ID / Passport</label>
                <input type="text" name="national_id"
                    class="form-control @error('national_id') is-invalid @enderror"
                    value="{{ old('national_id') }}"
                    pattern="A\d{6}"
                    maxlength="7"
                    placeholder="A123456"
                    title="Format: A followed by 6 digits (e.g., A123456)">
                <small class="text-muted">Format: <strong>A</strong> followed by 6 digits (e.g., A123456).</small>
                @error('national_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold small">Bank Account Details</label>
                <input type="text" name="bank_account"
                    class="form-control @error('bank_account') is-invalid @enderror"
                    value="{{ old('bank_account') }}"
                    pattern="BML-\d{9}"
                    maxlength="13"
                    placeholder="BML-123456789"
                    title="Format: BML- followed by 9 digits (e.g., BML-123456789)">
                <small class="text-muted">Format: <strong>BML-</strong> followed by 9 digits (e.g., BML-123456789).</small>
                @error('bank_account')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold small">Residential / Contact Address</label>
                <textarea name="address" rows="2"
                          class="form-control @error('address') is-invalid @enderror">{{ old('address') }}</textarea>
                @error('address')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <button type="submit" class="btn btn-hr w-100">Create Account</button>

        <p class="text-center text-muted small mt-4 mb-0">
            Already have an account?
            <a href="{{ route('login') }}" class="text-decoration-none fw-bold">Log in</a>
        </p>
    </form>
</div>

<script>
(function () {
    const clientFields = document.getElementById('client-fields');
    const ownerFields  = document.getElementById('owner-fields');
    const roleRadios   = document.querySelectorAll('input[name="role"]');

    function toggleRoleFields() {
        const selected = document.querySelector('input[name="role"]:checked')?.value;

        clientFields.style.display = selected === 'client' ? 'block' : 'none';
        ownerFields.style.display  = selected === 'property_owner' ? 'block' : 'none';

        // Disable hidden fields so they aren't submitted with empty/invalid data
        clientFields.querySelectorAll('input, select, textarea').forEach(el => {
            el.disabled = selected !== 'client';
        });
        ownerFields.querySelectorAll('input, select, textarea').forEach(el => {
            el.disabled = selected !== 'property_owner';
        });
    }

    roleRadios.forEach(r => r.addEventListener('change', toggleRoleFields));
    toggleRoleFields(); // run on load to preserve state after validation errors
})();
</script>
@endsection