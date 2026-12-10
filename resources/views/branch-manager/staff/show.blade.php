@extends('branch-manager.layouts.master')

@section('title', $staff->name . ' - Staff Profile')

@section('content')
<div class="page-heading">
    <div class="mb-3">
        <a href="{{ route('branch-manager.staff.index') }}" class="btn btn-secondary px-3 py-2 rounded-pill fw-bold" style="font-size: 0.875rem;">
            ← Back to Staff
        </a>
    </div>
    <div class="d-flex align-items-center gap-3">
        <h1 class="page-title mb-0">{{ $staff->name }}</h1>
        <span style="font-size: 11px; padding: 0.25rem 0.6rem; border-radius: 4px; font-weight: 700; text-transform: uppercase; background: #eee5da; color: #4a5568;">
            {{ $staff->role->label() }}
        </span>
    </div>
    <p class="page-description mt-2">Manage this employee's details and review their performance indicators.</p>
</div>

<div class="row g-4">
    {{-- Left Column: Employee Details --}}
    <div class="col-12 col-md-5">
        <div class="card p-4" style="height: 100%;">
            <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                <div style="width: 50px; height: 50px; border-radius: 50%; background: #e3cdb8; color: #5b3d2e; display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 800;">
                    {{ strtoupper(substr($staff->name, 0, 1)) }}
                </div>
                <div>
                    <div class="fw-bold" style="font-size: 15px;">{{ $staff->name }}</div>
                    <div style="font-size: 12px; color: #71829e;">{{ $staff->email }}</div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-6">
                    <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Employee Number</div>
                    <div class="fw-bold mt-1">
                        {{ $staff->role === \App\Enums\UserRoles::STAFF ? $staff->staffProfile?->employee_number : $staff->receptionist?->employee_number }}
                    </div>
                </div>
                <div class="col-6">
                    <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Status</div>
                    <div class="fw-bold mt-1" style="color: {{ $staff->status === 'active' ? '#33825a' : '#ba1a1a' }}; text-transform: capitalize;">
                        {{ $staff->status }}
                    </div>
                </div>
                <div class="col-12">
                    <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Phone</div>
                    <div class="fw-bold mt-1">{{ $staff->phone ?? '—' }}</div>
                </div>
                <div class="col-12">
                    <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Hired / Appointed Date</div>
                    <div class="fw-bold mt-1">
                        {{ $staff->role === \App\Enums\UserRoles::STAFF ? $staff->staffProfile?->hired_at?->format('d M Y') : $staff->receptionist?->hired_at?->format('d M Y') ?? '—' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Column: Workload & History --}}
    <div class="col-12 col-md-7">
        {{-- Workload Card --}}
        <div class="card p-4 mb-4">
            <h3 class="h6 fw-bold mb-4 pb-3 border-bottom">Workload & Performance</h3>
            
            <div class="row g-3 text-center">
                <div class="col-4">
                    <div style="background: #f4f7fb; padding: 1.5rem 1rem; border-radius: 8px;">
                        <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Applications<br>Reviewed</div>
                        <div class="display-6 fw-bold mt-2" style="color: #151e32;">{{ $applicationsReviewed }}</div>
                    </div>
                </div>
                <div class="col-4">
                    <div style="background: #f4f7fb; padding: 1.5rem 1rem; border-radius: 8px;">
                        <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Viewings<br>Managed</div>
                        <div class="display-6 fw-bold mt-2" style="color: #151e32;">{{ $viewingsCount }}</div>
                    </div>
                </div>
                <div class="col-4">
                    <div style="background: #f4f7fb; padding: 1.5rem 1rem; border-radius: 8px;">
                        <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Leases<br>Created</div>
                        <div class="display-6 fw-bold mt-2" style="color: #151e32;">{{ $leasesCount }}</div>
                    </div>
                </div>
            </div>

            <div class="alert alert-info mt-4 mb-0 small d-flex align-items-center gap-2">
                <span class="material-symbols-outlined" style="font-size: 20px;">info</span>
                <span>Performance metrics will be populated once the Viewing, Application, and Lease operations are fully integrated.</span>
            </div>
        </div>

        {{-- Employee ID History Card (Now aligned properly in the right column) --}}
        <div class="card p-4">
            <h3 class="h6 fw-bold mb-3 pb-3 border-bottom">Employee ID History</h3>
            <ul class="list-unstyled mb-0">
                @if($staff->staffProfile)
                    <li class="mb-2 d-flex justify-content-between">
                        <span class="text-muted">Staff ID:</span> 
                        <strong>{{ $staff->staffProfile->employee_number }}</strong>
                    </li>
                @endif
                @if($staff->receptionist)
                    <li class="mb-2 d-flex justify-content-between">
                        <span class="text-muted">Receptionist ID:</span> 
                        <strong>{{ $staff->receptionist->employee_number }}</strong>
                    </li>
                @endif
                @if(!$staff->staffProfile && !$staff->receptionist)
                    <li class="text-muted small">No ID history available.</li>
                @endif
            </ul>
        </div>
    </div>
</div>
@endsection