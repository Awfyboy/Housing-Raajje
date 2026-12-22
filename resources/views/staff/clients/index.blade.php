@extends('staff.layouts.master')

@section('title', 'Clients')

@section('content')
<div class="page-heading">
    <div class="eyebrow">Management</div>
    <h1 class="page-title">Clients</h1>
    <p class="page-description">View registered clients and their property leasing activity.</p>
</div>

<div class="card">
    <div class="card-heading d-flex justify-content-between align-items-center flex-wrap gap-3">
        <h2 class="card-title">All Clients</h2>

        {{-- Search & Filter --}}
        <form method="GET" action="{{ route('staff.clients.index') }}" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name, email, phone..."
                   class="form-control" style="padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd; min-width: 250px;">

            <select name="status" class="form-control" style="padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd;">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
            </select>

            <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 12px;">Filter</button>

            @if(request('search') || request('status'))
                <a href="{{ route('staff.clients.index') }}" class="btn btn-secondary" style="padding: 0.5rem 1rem; font-size: 12px;">Clear</a>
            @endif
        </form>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="border-bottom: 1px solid #dfe6ef;">
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Client</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Contact</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Budget / Pref</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Leased Property</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Status</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($clients as $client)
                    <tr style="border-bottom: 1px solid #f1f4f8;">
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="font-weight: 600; color: #151e32;">{{ $client->full_name ?? $client->user->name ?? 'Unknown' }}</div>
                            <div style="font-size: 11px; color: #71829e;">{{ $client->user->email ?? '' }}</div>
                        </td>
                        <td style="padding: 0.6rem 0.75rem; color: #4a5568;">
                            <div>{{ $client->phone ?? $client->user->phone ?? '—' }}</div>
                            <div style="font-size: 11px; color: #71829e;">{{ $client->preferred_location ?? 'Any location' }}</div>
                        </td>
                        <td style="padding: 0.6rem 0.75rem; color: #4a5568;">
                            <div style="font-weight: 600; color: #151e32;">
                                {{ $client->maximum_rent ? 'MVR ' . number_format((float) $client->maximum_rent, 0) : '—' }}
                            </div>
                            <div style="font-size: 11px; color: #71829e;">
                                {{ $client->preferred_rooms ? $client->preferred_rooms . ' beds' : 'Any beds' }}
                            </div>
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            @if ($client->activeLease)
                                <div style="font-weight: 600; color: #151e32;">{{ $client->activeLease->property_title }}</div>
                                <div style="font-size: 11px; color: #71829e;">
                                    {{ $client->activeLease->lease_number }} · MVR {{ number_format((float) $client->activeLease->monthly_rent, 0) }}
                                </div>
                            @else
                                <span style="font-size: 11px; color: #71829e;">No active lease</span>
                                @if ($client->applicationCount > 0)
                                    <div style="font-size: 11px; color: #71829e;">{{ $client->applicationCount }} application(s)</div>
                                @endif
                            @endif
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            @php
                                $userStatus = $client->user->status ?? 'active';
                                $statusStyle = match ($userStatus) {
                                    'active'    => 'background: #e5f5ec; color: #33825a;',
                                    'suspended' => 'background: #ffdad6; color: #ba1a1a;',
                                    default     => 'background: #f1f4f8; color: #71829e;',
                                };
                            @endphp
                            <span style="font-size: 10px; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: 700; text-transform: uppercase; {{ $statusStyle }}">
                                {{ $userStatus }}
                            </span>
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <a href="{{ route('staff.clients.show', $client) }}" class="btn btn-secondary" style="padding: 0.3rem 0.6rem; font-size: 10px;">
                                View
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding: 2rem; text-align: center; color: #a0aec0;">
                            No clients found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if ($clients->hasPages())
        <div class="mt-4 d-flex justify-content-between align-items-center" style="font-size: 12px; padding: 1rem;">
            <div style="color: #a0aec0;">Showing {{ $clients->firstItem() }}–{{ $clients->lastItem() }} of {{ $clients->total() }}</div>
            <div style="display: flex; gap: 0.25rem;">
                @if ($clients->onFirstPage())
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">« Prev</span>
                @else
                    <a href="{{ $clients->previousPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">« Prev</a>
                @endif
                <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8;">{{ $clients->currentPage() }}</span>
                @if ($clients->hasMorePages())
                    <a href="{{ $clients->nextPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">Next »</a>
                @else
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">Next »</span>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection