@extends('receptionist.layouts.master')

@section('title', 'Property Owners')

@section('content')
@php
    $th = 'padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;';
    $input = 'padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd;';
    $td = 'padding: 0.6rem 0.75rem; color: #4a5568;';
@endphp

<div class="page-heading">
    <div class="eyebrow">Contact Directory</div>
    <h1 class="page-title">Property Owners</h1>
    <p class="page-description">Search registered property owners and update their contact details.</p>
</div>

@if (session('status'))
    <div style="padding: 1rem; margin-bottom: 1.5rem; border-radius: 0.5rem; font-size: 12px; background: #e5f5ec; color: #33825a; border: 1px solid #46a773;">
        ✅ {{ session('status') }}
    </div>
@endif

<div class="card">
    <div class="card-heading" style="flex-wrap: wrap; gap: 1rem;">
        <h2 class="card-title">All Property Owners</h2>

        <form method="GET" action="{{ route('receptionist.owners.index') }}" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, email or phone..."
                   class="form-control" style="{{ $input }} min-width: 220px;">

            <select name="status" class="form-control" style="{{ $input }}">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
            </select>

            <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; min-height: 38px; font-size: 12px;">Filter</button>

            @if (request()->hasAny(['search', 'status']))
                <a href="{{ route('receptionist.owners.index') }}" class="btn btn-secondary" style="padding: 0.5rem 1rem; min-height: 38px; font-size: 12px;">Clear</a>
            @endif
        </form>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="border-bottom: 1px solid #dfe6ef;">
                    <th style="{{ $th }}">Name</th>
                    <th style="{{ $th }}">Email</th>
                    <th style="{{ $th }}">Phone</th>
                    <th style="{{ $th }}">Status</th>
                    <th style="{{ $th }}">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($owners as $owner)
                    <tr style="border-bottom: 1px solid #f1f4f8;">
                        <td style="padding: 0.6rem 0.75rem; font-weight: 600; color: #151e32;">{{ $owner->user->name }}</td>
                        <td style="{{ $td }}">{{ $owner->user->email }}</td>
                        <td style="{{ $td }}">{{ $owner->user->phone ?? '—' }}</td>
                        <td style="padding: 0.6rem 0.75rem;">
                            @if ($owner->user->status === 'active')
                                <span style="font-size: 10px; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em; background: #e5f5ec; color: #33825a;">Active</span>
                            @else
                                <span style="font-size: 10px; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em; background: #ffdad6; color: #ba1a1a;">{{ ucfirst($owner->user->status) }}</span>
                            @endif
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="display: flex; gap: 0.4rem;">
                                <a href="{{ route('receptionist.owners.show', $owner) }}" class="btn btn-secondary" style="padding: 0.3rem 0.6rem; min-height: 28px; font-size: 10px;">View</a>
                                <a href="{{ route('receptionist.owners.edit', $owner) }}" class="btn btn-secondary" style="padding: 0.3rem 0.6rem; min-height: 28px; font-size: 10px;">Edit</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="padding: 2rem; text-align: center; color: #a0aec0;">
                            No property owners found matching your search.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('receptionist.partials.pagination', ['paginator' => $owners])
</div>
@endsection