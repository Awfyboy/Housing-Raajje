@extends('branch-manager.layouts.master')

@section('title', 'Clients & Owners')

@section('content')
<div class="page-heading">
    <div class="eyebrow">Branch Management</div>
    <h1 class="page-title">Clients & Owners</h1>
    <p class="page-description">View contact information for clients and owners associated with your branch.</p>
</div>

{{-- ================= CLIENTS TABLE ================= --}}
<div class="card mb-4">
    <div class="card-heading d-flex justify-content-between align-items-center">
        <h2 class="card-title">Clients</h2>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="border-bottom: 1px solid #dfe6ef;">
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Name</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Contact Info</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Preferences</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($clients as $client)
                    <tr style="border-bottom: 1px solid #f1f4f8;">
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="font-weight: 600; color: #151e32;">{{ $client->name }}</div>
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="color: #4a5568;">{{ $client->email }}</div>
                            <div style="font-size: 11px; color: #71829e;">{{ $client->phone ?? 'No phone' }}</div>
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="font-size: 11px; color: #4a5568;">
                                <strong>Budget:</strong> MVR {{ number_format($client->clientProfile->maximum_rent ?? 0) }}
                            </div>
                            <div style="font-size: 11px; color: #4a5568;">
                                <strong>Location:</strong> {{ $client->clientProfile->preferred_location ?? 'Any' }}
                            </div>
                            <div style="font-size: 11px; color: #4a5568;">
                                <strong>Rooms:</strong> {{ $client->clientProfile->preferred_rooms ?? 'Any' }}
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" style="padding: 2rem; text-align: center; color: #a0aec0;">
                            No clients found for this branch.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Clients Pagination --}}
    @if ($clients->hasPages())
        <div class="mt-4 d-flex justify-content-between align-items-center" style="font-size: 12px; padding: 1rem;">
            <div style="color: #a0aec0;">
                Showing {{ $clients->firstItem() }}–{{ $clients->lastItem() }} of {{ $clients->total() }}
            </div>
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

{{-- ================= OWNERS TABLE ================= --}}
<div class="card">
    <div class="card-heading d-flex justify-content-between align-items-center">
        <h2 class="card-title">Property Owners</h2>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="border-bottom: 1px solid #dfe6ef;">
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Name</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Contact Info</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: #71829e; font-weight: 700;">Payout & Verification</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($owners as $owner)
                    <tr style="border-bottom: 1px solid #f1f4f8;">
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="font-weight: 600; color: #151e32;">{{ $owner->name }}</div>
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="color: #4a5568;">{{ $owner->email }}</div>
                            <div style="font-size: 11px; color: #71829e;">{{ $owner->phone ?? 'No phone' }}</div>
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="font-size: 11px; color: #4a5568;">
                                <strong>Bank:</strong> 
                                @if($owner->ownerProfile->bank_account)
                                    ****{{ substr($owner->ownerProfile->bank_account, -4) }}
                                @else
                                    <span class="text-danger">Not provided</span>
                                @endif
                            </div>
                            <div style="font-size: 11px; color: #4a5568;">
                                <strong>ID:</strong> 
                                @if($owner->ownerProfile->national_id)
                                    {{ substr($owner->ownerProfile->national_id, 0, 2) }}****
                                @else
                                    <span class="text-danger">Not provided</span>
                                @endif
                            </div>
                            <div style="font-size: 11px; margin-top: 4px;">
                                <strong>Phone:</strong> 
                                @if($owner->ownerProfile->verified_phone)
                                    <span class="badge bg-success" style="font-size: 9px;">Verified</span>
                                @else
                                    <span class="badge bg-warning text-dark" style="font-size: 9px;">Unverified</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" style="padding: 2rem; text-align: center; color: #a0aec0;">
                            No owners found for this branch.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Owners Pagination --}}
    @if ($owners->hasPages())
        <div class="mt-4 d-flex justify-content-between align-items-center" style="font-size: 12px; padding: 1rem;">
            <div style="color: #a0aec0;">
                Showing {{ $owners->firstItem() }}–{{ $owners->lastItem() }} of {{ $owners->total() }}
            </div>
            <div style="display: flex; gap: 0.25rem;">
                @if ($owners->onFirstPage())
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">« Prev</span>
                @else
                    <a href="{{ $owners->previousPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">« Prev</a>
                @endif
                <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8;">{{ $owners->currentPage() }}</span>
                @if ($owners->hasMorePages())
                    <a href="{{ $owners->nextPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">Next »</a>
                @else
                    <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">Next »</span>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection