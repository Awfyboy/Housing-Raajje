@extends('branch-manager.layouts.master')

@section('title', 'Branch Properties')

@section('content')
<div class="page-heading d-flex justify-content-between align-items-center">
    <div>
        <div class="eyebrow">Branch Management</div>
        <h1 class="page-title">Properties</h1>
        <p class="page-description">View and monitor the properties under your branch.</p>
    </div>
</div>

<div class="card">
    <div class="card-heading d-flex justify-content-between align-items-center flex-wrap gap-3">
        <h2 class="card-title">Property Inventory</h2>
        
        {{-- Search & Filter Form --}}
        <form method="GET" action="{{ route('branch-manager.properties.index') }}" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title, address, or location..." 
                   class="form-control" style="padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd; min-width: 250px;">
            
            <select name="status" class="form-control" style="padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd;">
                <option value="">All Statuses</option>
                <option value="available" {{ request('status') === 'available' ? 'selected' : '' }}>Available</option>
                <option value="rented" {{ request('status') === 'rented' ? 'selected' : '' }}>Rented</option>
                <option value="unavailable" {{ request('status') === 'unavailable' ? 'selected' : '' }}>Unavailable</option>
            </select>

            <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; min-height: 38px; font-size: 12px;">Filter</button>
            
            @if(request('search') || request('status'))
                <a href="{{ route('branch-manager.properties.index') }}" class="btn btn-secondary" style="padding: 0.5rem 1rem; min-height: 38px; font-size: 12px;">Clear</a>
            @endif
        </form>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="border-bottom: 1px solid #dfe6ef;">
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Property</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Owner</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Type</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Rent</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Status</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($properties as $property)
                    <tr style="border-bottom: 1px solid #f1f4f8;">
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="font-weight: 600; color: #151e32;">{{ $property->title }}</div>
                            <div style="font-size: 11px; color: #71829e;">{{ $property->address }}</div>
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="color: #4a5568; font-weight: 600;">{{ $property->owner->user->name ?? 'Unknown Owner' }}</div>
                        </td>
                        <td style="padding: 0.6rem 0.75rem; text-transform: capitalize; color: #4a5568;">
                            {{ $property->property_type }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem; font-weight: 600; color: #151e32; white-space: nowrap;">
                            MVR {{ number_format($property->monthly_rent, 0) }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            @php
                                $statusStyle = match ($property->status) {
                                    'available'   => 'background: #e5f5ec; color: #33825a;',
                                    'rented'      => 'background: #eee5da; color: #4a5568;',
                                    'unavailable' => 'background: #ffdad6; color: #ba1a1a;',
                                    default       => 'background: #f1f4f8; color: #71829e;',
                                };
                            @endphp
                            <span style="font-size: 10px; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em; {{ $statusStyle }}">
                                {{ $property->status }}
                            </span>
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <a href="{{ route('branch-manager.properties.show', $property) }}" class="btn btn-secondary" style="padding: 0.3rem 0.6rem; min-height: 28px; font-size: 10px;">
                                View
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding: 2rem; text-align: center; color: #a0aec0;">
                            No properties found for this branch.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if ($properties->hasPages())
        <div class="mt-4 d-flex justify-content-between align-items-center" style="font-size: 12px; padding: 1rem;">
            <div style="color: #a0aec0;">
                Showing {{ $properties->firstItem() }}–{{ $properties->lastItem() }} of {{ $properties->total() }}
            </div>
            <div style="display: flex; gap: 0.25rem;">
                @if ($properties->onFirstPage())
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">« Prev</span>
                @else
                    <a href="{{ $properties->previousPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">« Prev</a>
                @endif
                <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8;">{{ $properties->currentPage() }}</span>
                @if ($properties->hasMorePages())
                    <a href="{{ $properties->nextPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">Next »</a>
                @else
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">Next »</span>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection