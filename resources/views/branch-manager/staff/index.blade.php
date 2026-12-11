@extends('branch-manager.layouts.master')

@section('title', 'Staff Management')

@section('content')
<div class="page-heading d-flex justify-content-between align-items-center">
    <div>
        <div class="eyebrow">Branch Management</div>
        <h1 class="page-title">Staff Management</h1>
        <p class="page-description">Manage staff and receptionists assigned to your branch.</p>
    </div>
    <a href="{{ route('branch-manager.staff.create') }}" class="btn btn-primary">
        <span class="material-symbols-outlined">add</span> Add Staff
    </a>
</div>

@if (session('status'))
    <div class="alert small mb-4" style="padding: 1rem; border-radius: 0.5rem; background: #e5f5ec; color: #33825a; border: 1px solid #46a773;">
        ✅ {{ session('status') }}
    </div>
@endif

<div class="card">
    <div class="card-heading d-flex justify-content-between align-items-center flex-wrap gap-3">
        <h2 class="card-title">Branch Team</h2>
        
        <form method="GET" action="{{ route('branch-manager.staff.index') }}" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name or email..." 
                   class="form-control" style="padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd; min-width: 200px;">
            
            <select name="role" class="form-control" style="padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd;">
                <option value="">All Roles</option>
                <option value="staff" {{ request('role') === 'staff' ? 'selected' : '' }}>Staff / Specialist</option>
                <option value="receptionist" {{ request('role') === 'receptionist' ? 'selected' : '' }}>Receptionist</option>
            </select>

            <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; min-height: 38px; font-size: 12px;">Filter</button>
            @if(request('search') || request('role'))
                <a href="{{ route('branch-manager.staff.index') }}" class="btn btn-secondary" style="padding: 0.5rem 1rem; min-height: 38px; font-size: 12px;">Clear</a>
            @endif
        </form>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="border-bottom: 1px solid #dfe6ef;">
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Name</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Role</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Employee ID</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Status</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($staff as $member)
                    <tr style="border-bottom: 1px solid #f1f4f8;">
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="font-weight: 600; color: #151e32;">{{ $member->name }}</div>
                            <div style="font-size: 11px; color: #71829e;">{{ $member->email }}</div>
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <span style="font-size: 10px; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: 700; text-transform: uppercase; background: #eee5da; color: #4a5568;">
                                {{ $member->role->label() }}
                            </span>
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            @php
                                $employeeId = match($member->role) {
                                    \App\Enums\UserRoles::STAFF => $member->staffProfile?->employee_number,
                                    \App\Enums\UserRoles::RECEPTIONIST => $member->receptionist?->employee_number,
                                    default => null,
                                };
                            @endphp
                            @if($employeeId)
                                <span style="font-size: 10px; font-weight: 800; background: #eee5da; color: #6b4937; padding: 2px 6px; border-radius: 4px; border: 1px solid #d8c3ae;">
                                    {{ $employeeId }}
                                </span>
                            @else
                                <span style="color: #a0aec0; font-size: 11px;">—</span>
                            @endif
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            @if ($member->status === 'active')
                                <span style="font-size: 10px; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: 700; text-transform: uppercase; background: #e5f5ec; color: #33825a;">
                                    Active
                                </span>
                            @else
                                <span style="font-size: 10px; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: 700; text-transform: uppercase; background: #ffdad6; color: #ba1a1a;">
                                    {{ ucfirst($member->status) }}
                                </span>
                            @endif
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
                                <a href="{{ route('branch-manager.staff.show', $member) }}" class="btn btn-secondary" style="padding: 0.3rem 0.6rem; min-height: 28px; font-size: 10px;">
                                    View Profile
                                </a>
                                <a href="{{ route('branch-manager.staff.edit', $member) }}" class="btn btn-secondary" style="padding: 0.3rem 0.6rem; min-height: 28px; font-size: 10px;">
                                    Edit
                                </a>

                                @if ($member->status === 'active')
                                    <form method="POST" action="{{ route('branch-manager.staff.suspend', $member) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-secondary" style="padding: 0.3rem 0.6rem; min-height: 28px; font-size: 10px; color: #b45309;" onclick="return confirm('Suspend {{ $member->name }}?')">
                                            Suspend
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('branch-manager.staff.reactivate', $member) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-secondary" style="padding: 0.3rem 0.6rem; min-height: 28px; font-size: 10px; color: #33825a;">
                                            Reactivate
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="padding: 2rem; text-align: center; color: #a0aec0;">
                            No staff members found for this branch.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($staff->hasPages())
        <div class="mt-4 d-flex justify-content-between align-items-center" style="font-size: 12px;">
            <div style="color: #a0aec0;">
                Showing {{ $staff->firstItem() }}–{{ $staff->lastItem() }} of {{ $staff->total() }}
            </div>
            <div style="display: flex; gap: 0.25rem;">
                @if ($staff->onFirstPage())
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">« Prev</span>
                @else
                    <a href="{{ $staff->previousPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">« Prev</a>
                @endif
                <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8;">{{ $staff->currentPage() }}</span>
                @if ($staff->hasMorePages())
                    <a href="{{ $staff->nextPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">Next »</a>
                @else
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">Next »</span>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection