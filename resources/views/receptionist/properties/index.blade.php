@extends('receptionist.layouts.master')

@section('title', 'Properties')

@push('styles')
<style>
    /* ---------- Filter bar (search + dropdown) ---------- */
    .filter-bar { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:18px; padding:14px 16px; border:1px solid var(--border); border-radius:var(--radius); background:var(--surface); box-shadow:var(--shadow); }
    .filter-bar input, .filter-bar select { height:38px; padding:0 12px; border:1px solid var(--border); border-radius:8px; background:var(--surface-input); color:var(--text-body); font-size:12px; }
    .filter-bar input[type="search"] { flex:1; min-width:200px; }

    /* ---------- Data table ---------- */
    .table-wrap { overflow-x:auto; border:1px solid var(--border); border-radius:var(--radius); background:var(--surface); box-shadow:var(--shadow); }
    table.data-table { width:100%; border-collapse:collapse; font-size:13px; }
    table.data-table th { padding:12px 16px; background:var(--surface-soft); color:var(--text-muted); font-size:10px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; text-align:left; white-space:nowrap; border-bottom:1px solid var(--border); }
    table.data-table td { padding:14px 16px; border-bottom:1px solid var(--border); color:var(--text-body); vertical-align:middle; }
    table.data-table tr:last-child td { border-bottom:0; }
    table.data-table tr:hover td { background:var(--surface-soft); }

    /* ---------- Cell typography ---------- */
    .prop-title { color:var(--text-primary); font-weight:700; }
    .prop-sub   { color:var(--text-muted); font-size:11px; margin-top:2px; }
    .prop-rent  { color:var(--text-primary); font-weight:800; white-space:nowrap; }

    /* ---------- Small buttons ---------- */
    .btn-sm { min-height:30px; padding:5px 10px; font-size:11px; border-radius:6px; }

    /* ---------- Empty state ---------- */
    .empty-state { padding:48px 20px; text-align:center; color:var(--text-muted); }
    .empty-state .material-symbols-outlined { font-size:42px; opacity:.5; display:block; margin-bottom:8px; }
</style>
@endpush

@section('content')
    <div class="page-heading">
        <span class="eyebrow">Contact Directory</span>
        <h1 class="page-title">Properties</h1>
        <p class="page-description">@if (auth()->user()->branch)
                                        Search properties in {{ auth()->user()->branch->name }} and view their details.
                                    @else
                                        You are not assigned to a branch yet, no properties to view.
                                    @endif</p>
    </div>

    <form method="GET" action="{{ route('receptionist.properties.index') }}" class="filter-bar">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search title, address, location…">

        <select name="status">
            <option value="">All statuses</option>
            <option value="available"   @selected(request('status') === 'available')>Available</option>
            <option value="rented"      @selected(request('status') === 'rented')>Rented</option>
            <option value="unavailable" @selected(request('status') === 'unavailable')>Unavailable</option>
        </select>

        <button type="submit" class="btn btn-primary btn-sm">Filter</button>

        @if (request()->anyFilled(['search', 'status']))
            <a href="{{ route('receptionist.properties.index') }}" class="btn btn-secondary btn-sm">Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        @if ($properties->isEmpty())
            <div class="empty-state">
                <span class="material-symbols-outlined">apartment</span>
                <p>No properties match your search.</p>
            </div>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Property</th>
                        <th>Rent</th>
                        <th>Type</th>
                        <th>Bedrooms</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($properties as $property)
                        <tr>
                            <td>
                                <div class="prop-title">{{ $property->title }}</div>
                                <div class="prop-sub">{{ $property->address }} · {{ $property->location }}</div>
                            </td>
                            <td class="prop-rent">MVR {{ number_format((float) $property->monthly_rent, 2) }}</td>
                            <td style="text-transform:capitalize;">{{ $property->property_type }}</td>
                            <td>{{ $property->bedrooms }}</td>
                            <td>
                                @php
                                    $statusClass = match ($property->status) {
                                        'available'   => 'status-success',
                                        'unavailable' => 'status-warning',
                                        default       => 'status-neutral',
                                    };
                                @endphp
                                <span class="status {{ $statusClass }}">
                                    <span class="status-dot"></span>{{ $property->status }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('receptionist.properties.show', $property) }}" class="btn btn-secondary btn-sm">View</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{-- Pagination footer --}}
    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 16px; font-size: 12px;">
        <div style="color: #a0aec0;">
            @if ($properties->total() > 0)
                Showing {{ $properties->firstItem() }}–{{ $properties->lastItem() }} of {{ $properties->total() }}
            @else
                Showing 0 of 0
            @endif
        </div>

        <div style="display: flex; gap: 0.25rem; align-items: center;">
            @if ($properties->onFirstPage())
                <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">« Prev</span>
            @else
                <a href="{{ $properties->previousPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #ffffff; text-decoration: none; display: inline-block;">« Prev</a>
            @endif

            <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #111827;">{{ $properties->currentPage() }}</span>

            @if ($properties->hasMorePages())
                <a href="{{ $properties->nextPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #ffffff; text-decoration: none; display: inline-block;">Next »</a>
            @else
                <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">Next »</span>
            @endif
        </div>
    </div>
@endsection