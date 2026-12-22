@extends('staff.layouts.master')

@section('title', 'Leases')

@section('content')
<div class="page-heading">
    <div class="eyebrow">Rental Operations</div>
    <h1 class="page-title">Leases</h1>
    <p class="page-description">Manage active, pending, and historical lease agreements.</p>
</div>

@if (session('status'))
    <div class="alert alert-success mb-4">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger mb-4">{{ session('error') }}</div>
@endif

<div class="card">
    <div class="card-heading d-flex justify-content-between align-items-center flex-wrap gap-3">
        <h2 class="card-title">Lease Agreements</h2>

        <form method="GET" action="{{ route('staff.leases.index') }}" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search lease #, property, client..."
                   class="form-control" style="padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd; min-width: 220px;">

            <select name="status" class="form-control" style="padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd;">
                <option value="">All Statuses</option>
                <option value="pending_signature" {{ request('status') === 'pending_signature' ? 'selected' : '' }}>Pending Signature</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                <option value="terminated" {{ request('status') === 'terminated' ? 'selected' : '' }}>Terminated</option>
            </select>

            <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 12px;">Filter</button>
        </form>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="border-bottom: 1px solid #dfe6ef;">
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Lease #</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Property</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Client</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Period</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Rent</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Status</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($leases as $lease)
                    <tr style="border-bottom: 1px solid #f1f4f8;">
                        <td style="padding: 0.6rem 0.75rem; font-weight: 700; color: #151e32;">
                            {{ $lease->lease_number }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="font-weight: 600; color: #151e32;">{{ $lease->property->title ?? 'Deleted' }}</div>
                            <div style="font-size: 11px; color: #71829e;">{{ $lease->property->address ?? '—' }}</div>
                        </td>
                        <td style="padding: 0.6rem 0.75rem; color: #4a5568;">
                            {{ $lease->client->user->name ?? 'Unknown Client' }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem; font-size: 11px; color: #71829e;">
                            {{ optional($lease->start_date)->format('d M Y') }} → {{ optional($lease->end_date)->format('d M Y') }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem; font-weight: 600; color: #151e32;">
                            MVR {{ number_format((float) $lease->monthly_rent, 0) }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            @php
                                $statusStyle = match ($lease->status) {
                                    'active'            => 'background: #e5f5ec; color: #33825a;',
                                    'pending_signature' => 'background: #fff6df; color: #b45309;',
                                    'draft'             => 'background: #f1f4f8; color: #71829e;',
                                    'terminated'        => 'background: #ffdad6; color: #ba1a1a;',
                                    default             => 'background: #f1f4f8; color: #71829e;',
                                };
                            @endphp
                            <span style="font-size: 10px; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: 700; text-transform: uppercase; {{ $statusStyle }}">
                                {{ str_replace('_', ' ', $lease->status) }}
                            </span>
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <a href="{{ route('staff.leases.show', $lease) }}" class="btn btn-secondary" style="padding: 0.3rem 0.6rem; font-size: 10px;">
                                View
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding: 2rem; text-align: center; color: #a0aec0;">
                            No leases found. Create a lease from an approved application.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($leases->hasPages())
        <div class="mt-4 d-flex justify-content-between align-items-center" style="font-size: 12px; padding: 1rem;">
            <div style="color: #a0aec0;">Showing {{ $leases->firstItem() }}–{{ $leases->lastItem() }} of {{ $leases->total() }}</div>
            <div style="display: flex; gap: 0.25rem;">
                @if ($leases->onFirstPage())
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">« Prev</span>
                @else
                    <a href="{{ $leases->previousPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">« Prev</a>
                @endif
                <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8;">{{ $leases->currentPage() }}</span>
                @if ($leases->hasMorePages())
                    <a href="{{ $leases->nextPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">Next »</a>
                @else
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">Next »</span>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection