@extends('branch-manager.layouts.master')

@section('title', 'Property Registration Oversight')

@section('content')
<div class="page-heading d-flex justify-content-between align-items-center">
    <div>
        <div class="eyebrow">Branch Management</div>
        <h1 class="page-title">Registration Oversight</h1>
        <p class="page-description">Monitor the verification queue and staff performance.</p>
    </div>
</div>

<div class="card">
    <div class="card-heading d-flex justify-content-between align-items-center flex-wrap gap-3">
        <h2 class="card-title">Registration Queue</h2>

        <form method="GET" action="{{ route('branch-manager.properties.registrations') }}" style="display: flex; gap: 0.5rem;">
            <select name="status" class="form-control" style="padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd;">
                <option value="">All Statuses</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
            </select>
            <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; min-height: 38px; font-size: 12px;">Filter</button>
        </form>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="border-bottom: 1px solid #dfe6ef;">
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Property</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Owner</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Status</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Submitted</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Reviewed By (Staff)</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($registrations as $registration)
                    <tr style="border-bottom: 1px solid #f1f4f8;">
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="display:flex; gap:12px; align-items:center;">
                                <img src="{{ $registration->property->image_url }}"
                                     alt="{{ $registration->property->title }}"
                                     style="width:64px; height:48px; object-fit:cover; border-radius:6px; flex-shrink:0; background:#e3cdb8;">
                                <div>
                                    <div style="font-weight: 600; color: #151e32;">{{ $registration->property->title }}</div>
                                    <div style="font-size: 11px; color: #71829e;">{{ $registration->property->address }}</div>
                                </div>
                            </div>
                        </td>

                        <td style="padding: 0.6rem 0.75rem; color: #4a5568;">
                            {{ $registration->property->owner->user->name ?? 'Unknown' }}
                        </td>

                        <td style="padding: 0.6rem 0.75rem;">
                            @php
                                $statusStyle = match ($registration->status) {
                                    'approved' => 'background: #e5f5ec; color: #33825a;',
                                    'rejected' => 'background: #ffdad6; color: #ba1a1a;',
                                    'pending'  => 'background: #fff6df; color: #b45309;',
                                    default    => 'background: #f1f4f8; color: #71829e;',
                                };
                            @endphp
                            <span style="font-size: 10px; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em; {{ $statusStyle }}">
                                {{ $registration->status }}
                            </span>
                        </td>

                        <td style="padding: 0.6rem 0.75rem; font-size: 11px; color: #71829e;">
                            {{ optional($registration->submitted_at)->format('d M Y, H:i') }}
                        </td>

                        <td style="padding: 0.6rem 0.75rem;">
                            @if($registration->reviewer)
                                <div style="font-weight: 600; color: #151e32;">{{ $registration->reviewer->name }}</div>
                                <div style="font-size: 11px; color: #71829e;">{{ optional($registration->reviewed_at)->format('d M Y') }}</div>
                            @else
                                <span class="text-muted small">Awaiting Staff Review</span>
                            @endif
                        </td>

                        <td style="padding: 0.6rem 0.75rem;">
                            <a href="{{ route('branch-manager.properties.registrations.show', $registration) }}"
                               class="btn btn-primary" style="padding: 0.3rem 0.6rem; font-size: 10px;">
                                View Details
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding: 2rem; text-align: center; color: #a0aec0;">
                            No registrations found for this branch.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if ($registrations->hasPages())
        <div class="mt-4 d-flex justify-content-between align-items-center" style="font-size: 12px; padding: 1rem;">
            <div style="color: #a0aec0;">
                Showing {{ $registrations->firstItem() }}–{{ $registrations->lastItem() }} of {{ $registrations->total() }}
            </div>
            <div style="display: flex; gap: 0.25rem;">
                @if ($registrations->onFirstPage())
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">« Prev</span>
                @else
                    <a href="{{ $registrations->previousPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">« Prev</a>
                @endif
                <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8;">{{ $registrations->currentPage() }}</span>
                @if ($registrations->hasMorePages())
                    <a href="{{ $registrations->nextPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">Next »</a>
                @else
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">Next »</span>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection