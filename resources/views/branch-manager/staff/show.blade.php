@extends('branch-manager.layouts.master')

@section('title', $staff->name . ' - Staff Profile')

@section('content')
<div class="page-heading">
    <div class="mb-3">
        <a href="{{ route('branch-manager.staff.index') }}" class="btn btn-secondary px-3 py-2 rounded-pill fw-bold" style="font-size: 0.875rem;">
            ← Back to Staff
        </a>
    </div>
    <h1 class="page-title">{{ $staff->name }}</h1>
    <p class="page-description">{{ $staff->role->label() }}</p>
</div>

<div class="row g-4">
    {{-- Profile Info --}}
    <div class="col-12 col-md-4">
        <div class="card p-4">
            <h3 class="h6 fw-bold mb-3">Employee Details</h3>
            
            <div class="mb-3">
                <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Email</div>
                <div class="fw-bold">{{ $staff->email }}</div>
            </div>
            <div class="mb-3">
                <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Phone</div>
                <div class="fw-bold">{{ $staff->phone ?? '—' }}</div>
            </div>
            <div class="mb-3">
                <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Employee Number</div>
                <div class="fw-bold">
                    {{ $staff->role === \App\Enums\UserRoles::STAFF ? $staff->staffProfile?->employee_number : $staff->receptionist?->employee_number }}
                </div>
            </div>
            <div class="mb-3">
                <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Status</div>
                <div class="fw-bold" style="color: {{ $staff->status === 'active' ? '#33825a' : '#ba1a1a' }}">
                    {{ ucfirst($staff->status) }}
                </div>
            </div>
        </div>
    </div>

    {{-- Workload Indicators --}}
    <div class="col-12 col-md-8">
        <div class="card p-4">
            <h3 class="h6 fw-bold mb-4">Workload & Performance</h3>
            
            <div class="row g-4">
                <div class="col-6 col-md-4 text-center">
                    <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Applications Reviewed</div>
                    <div class="display-6 fw-bold">{{ $applicationsReviewed }}</div>
                </div>
                <div class="col-6 col-md-4 text-center">
                    <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Viewings Managed</div>
                    <div class="display-6 fw-bold">{{ $viewingsCount }}</div>
                </div>
                <div class="col-6 col-md-4 text-center">
                    <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Leases Created</div>
                    <div class="display-6 fw-bold">{{ $leasesCount }}</div>
                </div>
            </div>

            <div class="alert alert-info mt-4 mb-0 small">
                <span class="material-symbols-outlined align-middle" style="font-size: 16px;">info</span>
                Performance metrics will be populated once the Viewing, Application, and Lease operations are fully integrated.
            </div>
        </div>
    </div>
</div>
@endsection