@extends('admin.layouts.master')

@section('title', $user->name . ' - Profile')

@section('content')
<div class="page-heading">
    <div class="mb-3">
        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary px-3 py-2 rounded-pill fw-bold" style="font-size: 0.875rem;">
            ← Back to Users
        </a>
    </div>
    <div class="d-flex align-items-center gap-3">
        <h1 class="page-title mb-0">{{ $user->name }}</h1>
        <span style="font-size: 11px; padding: 0.25rem 0.6rem; border-radius: 4px; font-weight: 800; text-transform: uppercase; background: #eee5da; color: #4a5568;">
            {{ $user->role->label() }}
        </span>
    </div>
    <p class="page-description mt-2">View user details and complete employment history.</p>
</div>

<div class="row g-4">
    {{-- Left Column: User Details --}}
    <div class="col-12 col-md-5">
        <div class="card p-4" style="height: 100%;">
            <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                <div style="width: 50px; height: 50px; border-radius: 50%; background: #e3cdb8; color: #5b3d2e; display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 800;">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div>
                    <div class="fw-bold" style="font-size: 15px;">{{ $user->name }}</div>
                    <div style="font-size: 12px; color: #71829e;">{{ $user->email }}</div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-6">
                    <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">System Role</div>
                    <div class="fw-bold mt-1">{{ $user->role->label() }}</div>
                </div>
                <div class="col-6">
                    <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Status</div>
                    <div class="fw-bold mt-1" style="color: {{ $user->status === 'active' ? '#33825a' : '#ba1a1a' }}; text-transform: capitalize;">
                        {{ $user->status }}
                    </div>
                </div>

                {{-- Show Branch ONLY if they are a staff role --}}
                @if(in_array($user->role, [\App\Enums\UserRoles::STAFF, \App\Enums\UserRoles::RECEPTIONIST, \App\Enums\UserRoles::BRANCH_MANAGER]) && $user->branch)
                    <div class="col-6">
                        <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Branch</div>
                        <div class="fw-bold mt-1">{{ $user->branch->name }}</div>
                    </div>
                @endif

                <div class="col-6">
                    <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">MFA</div>
                    <div class="fw-bold mt-1">{{ $user->mfa_enabled ? 'Enabled' : 'Disabled' }}</div>
                </div>
                <div class="col-12">
                    <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Phone</div>
                    <div class="fw-bold mt-1">{{ $user->phone ?? '—' }}</div>
                </div>
                <div class="col-12">
                    <div style="font-size: 11px; color: #71829e; font-weight: 700; text-transform: uppercase;">Joined</div>
                    <div class="fw-bold mt-1">{{ $user->created_at->format('d M Y') }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Column: Employment & Role History --}}
    <div class="col-12 col-md-7">
        <div class="card p-4" style="height: 100%;">
            <h3 class="h6 fw-bold mb-4 pb-3 border-bottom">Employment History</h3>
            
            <div class="alert alert-info small mb-4">
                <span class="material-symbols-outlined align-middle" style="font-size: 16px;">info</span>
                Employee IDs and branch assignments are preserved even if a user changes roles.
            </div>

            {{-- Section 1: Active Profile Records --}}
            <h4 class="h6 mb-3 text-muted">Active Profile Records</h4>
            <ul class="list-group list-group-flush mb-4">
                {{-- Admin --}}
                @if($user->admin)
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div>
                            <h4 class="h6 mb-0 fw-bold">System Administrator</h4>
                            <small class="text-muted">Appointed: {{ optional($user->admin->appointed_at)->format('d M Y') ?? 'N/A' }}</small>
                        </div>
                        <span class="badge bg-dark rounded-pill px-3 py-2">{{ $user->admin->employee_number }}</span>
                    </li>
                @endif

                {{-- Branch Manager --}}
                @if($user->branchManager)
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div>
                            <h4 class="h6 mb-0 fw-bold">Branch Manager</h4>
                            <small class="text-muted">Appointed: {{ optional($user->branchManager->appointed_at)->format('d M Y') ?? 'N/A' }}</small>
                        </div>
                        <span class="badge bg-primary rounded-pill px-3 py-2">{{ $user->branchManager->employee_number }}</span>
                    </li>
                @endif

                {{-- Staff --}}
                @if($user->staffProfile)
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div>
                            <h4 class="h6 mb-0 fw-bold">Staff / Specialist</h4>
                            <small class="text-muted">Hired: {{ optional($user->staffProfile->hired_at)->format('d M Y') ?? 'N/A' }}</small>
                        </div>
                        <span class="badge bg-success rounded-pill px-3 py-2">{{ $user->staffProfile->employee_number }}</span>
                    </li>
                @endif

                {{-- Receptionist --}}
                @if($user->receptionist)
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div>
                            <h4 class="h6 mb-0 fw-bold">Receptionist</h4>
                            <small class="text-muted">Hired: {{ optional($user->receptionist->hired_at)->format('d M Y') ?? 'N/A' }}</small>
                        </div>
                        <span class="badge bg-warning text-dark rounded-pill px-3 py-2">{{ $user->receptionist->employee_number }}</span>
                    </li>
                @endif

                {{-- No Records --}}
                @if(!$user->admin && !$user->branchManager && !$user->staffProfile && !$user->receptionist)
                    <li class="list-group-item px-0 text-center text-muted py-4">
                        No active employment records. This user is currently a {{ $user->role->label() }}.
                    </li>
                @endif
            </ul>

            {{-- Section 2: Role Change Timeline --}}
            <h4 class="h6 mb-3 text-muted mt-4">Role Change Timeline</h4>
            <div class="timeline">
                @forelse($roleHistory as $log)
                    <div class="mb-3 pb-3 border-bottom">
                        <div class="d-flex justify-content-between">
                            <strong class="text-dark" style="font-size: 13px;">
                                {{ $log->action === 'CREATE_USER' ? 'Account Created' : 'Role Changed' }}
                            </strong>
                            <small class="text-muted">{{ $log->created_at->format('d M Y, H:i') }}</small>
                        </div>
                        <div class="text-muted small mt-1">{{ $log->description }}</div>
                        
                        {{-- Show the branch they were assigned to during this change --}}
                        @if($log->details && isset($log->details['branch_id']) && $log->details['branch_id'])
                            <div class="small mt-1">
                                Assigned Branch: 
                                <strong>{{ \App\Models\Entity\Branch::find($log->details['branch_id'])?->name ?? 'Unknown' }}</strong>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-muted small">No role history available.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection