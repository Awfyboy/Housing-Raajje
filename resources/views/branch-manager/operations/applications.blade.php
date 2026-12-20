@extends('branch-manager.layouts.master')

@section('title', 'Applications Oversight')

@section('content')
<div class="page-heading d-flex justify-content-between align-items-center">
    <div>
        <div class="eyebrow">Operations Oversight</div>
        <h1 class="page-title">Applications</h1>
        <p class="page-description">Monitor client applications and staff performance in your branch.</p>
    </div>
</div>

<div class="card">
    <div class="card-heading d-flex justify-content-between align-items-center flex-wrap gap-3">
        <h2 class="card-title">Application Queue</h2>

        <form method="GET" action="{{ route('branch-manager.operations.applications') }}" style="display: flex; gap: 0.5rem;">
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
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Client</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Status</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Date</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Reviewed By (Staff)</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($applications as $application)
                    <tr style="border-bottom: 1px solid #f1f4f8;">
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="font-weight: 600; color: #151e32;">{{ $application->property->title ?? 'Property Deleted' }}</div>
                            <div style="font-size: 11px; color: #71829e;">{{ $application->property->address ?? 'N/A' }}</div>
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="color: #4a5568; font-weight: 600;">{{ $application->client->user->name ?? 'Unknown Client' }}</div>
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            @php
                                $statusStyle = match ($application->status) {
                                    'approved' => 'background: #e5f5ec; color: #33825a;',
                                    'rejected' => 'background: #ffdad6; color: #ba1a1a;',
                                    'withdrawn'=> 'background: #f1f4f8; color: #71829e;',
                                    default    => 'background: #fff6df; color: #b45309;',
                                };
                            @endphp
                            <span style="font-size: 10px; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em; {{ $statusStyle }}">
                                {{ str_replace('_', ' ', $application->status) }}
                            </span>
                        </td>
                        <td style="padding: 0.6rem 0.75rem; font-size: 11px; color: #71829e;">
                            {{ optional($application->submitted_at)->format('d M Y') }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            @if($application->reviewer)
                                <div style="font-weight: 600; color: #151e32;">{{ $application->reviewer->name }}</div>
                                <div style="font-size: 11px; color: #71829e;">{{ optional($application->reviewed_at)->format('d M Y') }}</div>
                            @else
                                <span class="text-muted small">Awaiting Staff</span>
                            @endif
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <a href="{{ route('branch-manager.operations.applications.show', $application) }}"
                               style="display: inline-block; padding: 0.4rem 0.75rem; border: 1px solid #dfe6ef; border-radius: 0.375rem; background: #ffffff; color: #151e32; font-size: 11px; font-weight: 600; text-decoration: none; white-space: nowrap;">
                                View Details
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding: 2rem; text-align: center; color: #a0aec0;">
                            No applications found for this branch.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if ($applications->hasPages())
        <div class="mt-4 d-flex justify-content-between align-items-center" style="font-size: 12px; padding: 1rem;">
            <div style="color: #a0aec0;">Showing {{ $applications->firstItem() }}–{{ $applications->lastItem() }} of {{ $applications->total() }}</div>
            <div style="display: flex; gap: 0.25rem;">
                @if ($applications->onFirstPage())
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">« Prev</span>
                @else
                    <a href="{{ $applications->previousPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">« Prev</a>
                @endif
                <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8;">{{ $applications->currentPage() }}</span>
                @if ($applications->hasMorePages())
                    <a href="{{ $applications->nextPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">Next »</a>
                @else
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">Next »</span>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection