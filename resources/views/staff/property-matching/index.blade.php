@extends('staff.layouts.master')

@section('title', 'Property Matching')

@section('content')
<div class="page-heading">
    <span class="eyebrow">Client Management</span>
    <h1 class="page-title">Property Matching</h1>
    <p class="page-description">Auto-suggested properties based on each client's preferences. Confirm to display on their dashboard.</p>
</div>

@if (session('success'))
    <div class="alert alert-success mb-4">{{ session('success') }}</div>
@endif

<form method="GET" class="mb-4" style="display:flex; gap:10px; max-width:420px;">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search client name or email…"
           style="flex:1; padding:0.6rem 0.9rem; border:1px solid #dfe6ef; border-radius:0.5rem;">
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
</form>

<div class="d-grid gap-4">
    @forelse($clients as $client)
        @php
            $confirmed = $client->confirmedProperties ?? collect();
            $suggested = $client->suggestedProperties ?? collect();
        @endphp

        <div class="card">
            <div class="card-heading d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="card-title">{{ $client->full_name ?? $client->user->name }}</h2>
                    <p class="small text-muted mb-0">
                        {{ $client->user->email ?? '' }}
                        @if ($client->phone ?? $client->user->phone)
                            · {{ $client->phone ?? $client->user->phone }}
                        @endif
                    </p>
                </div>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <span class="badge bg-light text-dark">Max MVR {{ number_format((float) ($client->maximum_rent ?? 0)) }}</span>
                    <span class="badge bg-light text-dark">{{ $client->preferred_location ?? 'Any location' }}</span>
                    <span class="badge bg-light text-dark">{{ $client->preferred_rooms ? $client->preferred_rooms . ' Beds' : 'Any beds' }}</span>
                </div>
            </div>

            {{-- Already recommended --}}
            @if ($confirmed->isNotEmpty())
                <div style="padding: 16px; border-bottom: 1px solid #dfe6ef; background: #f4fbf7;">
                    <div style="font-size:11px; text-transform:uppercase; font-weight:700; color:#33825a; letter-spacing:.04em; margin-bottom:10px;">
                        ✓ Properties already recommended
                    </div>
                    <div class="row g-3">
                        @foreach ($confirmed as $property)
                            <div class="col-12 col-md-6">
                                <div style="display:flex; gap:12px; padding:12px; border:1px solid #c7ead6; border-radius:0.5rem; background:#ffffff;">
                                    <div style="flex:1;">
                                        <div style="font-weight:700; color:#151e32;">{{ $property->title }}</div>
                                        <div style="font-size:12px; color:#71829e;">{{ $property->address }} · {{ $property->location }}</div>
                                        <div style="font-size:12px; margin-top:4px;">
                                            <strong>MVR {{ number_format((float) $property->monthly_rent) }}</strong>
                                            · {{ $property->bedrooms }} bed
                                            · {{ ucfirst($property->property_type) }}
                                        </div>
                                    </div>
                                    <form method="POST"
                                          action="{{ route('staff.property-matching.remove', [$client, $property]) }}"
                                          onsubmit="return confirm('Remove this recommendation?');"
                                          style="align-self:flex-start;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                style="border:none; background:transparent; color:#ba1a1a; cursor:pointer; font-size:11px; padding:4px 8px; font-weight:600;">
                                            Remove
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Suggestions (new matches not yet confirmed) --}}
            @if ($suggested->isNotEmpty())
                <form method="POST" action="{{ route('staff.property-matching.confirm', $client) }}" style="padding: 16px;">
                    @csrf

                    @if ($confirmed->isNotEmpty())
                        <div style="font-size:11px; text-transform:uppercase; font-weight:700; color:#71829e; letter-spacing:.04em; margin-bottom:10px;">
                            Additional suggested properties
                        </div>
                    @endif

                    <div class="row g-3">
                        @foreach ($suggested as $property)
                            <div class="col-12 col-md-6">
                                <label style="display:flex; gap:12px; padding:12px; border:1px solid #dfe6ef; border-radius:0.5rem; cursor:pointer; background:#fff;">
                                    <input type="checkbox" name="property_ids[]" value="{{ $property->id }}" style="margin-top:4px;">
                                    <div>
                                        <div style="font-weight:700; color:#151e32;">{{ $property->title }}</div>
                                        <div style="font-size:12px; color:#71829e;">{{ $property->address }} · {{ $property->location }}</div>
                                        <div style="font-size:12px; margin-top:4px;">
                                            <strong>MVR {{ number_format((float) $property->monthly_rent) }}</strong>
                                            · {{ $property->bedrooms }} bed
                                            · {{ ucfirst($property->property_type) }}
                                        </div>
                                    </div>
                                </label>
                            </div>
                        @endforeach
                    </div>

                    <div style="display:flex; justify-content:flex-end; margin-top:16px;">
                        <button type="submit" class="btn btn-primary btn-sm">Confirm Matches</button>
                    </div>
                </form>
            @elseif ($confirmed->isEmpty())
                <p class="small text-muted" style="padding: 16px; margin-bottom:0;">
                    No available properties match this client's preferences right now.
                </p>
            @else
                <p class="small text-muted" style="padding: 16px; margin-bottom:0;">
                    No additional matching properties to suggest right now.
                </p>
            @endif
        </div>
    @empty
        <div class="card" style="padding:2rem; text-align:center; color:#71829e;">
            No clients found.
        </div>
    @endforelse
</div>
@endsection