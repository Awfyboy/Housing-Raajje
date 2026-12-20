@extends('client.layouts.master')

@section('title', 'My Applications')
@section('activeNav', 'applications')

@push('styles')
<style>
    .application-card {
        background: var(--hr-surface);
        border: 1px solid var(--hr-border);
        border-radius: 1rem;
        padding: 1.5rem;
    }
    .status-badge {
        padding: 0.35rem 0.75rem;
        border-radius: 50rem;
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
</style>
@endpush

@section('content')
<div class="container-xxl px-3 px-lg-4 py-5">

    {{-- Back Button --}}
    <div class="mb-4">
        <a href="{{ route('client.dashboard') }}" class="btn btn-hr px-4 py-2 rounded-pill fw-bold" style="font-size: 0.875rem;">
            ← Back to Home
        </a>
    </div>

    <div class="mb-4">
        <h1 class="section-heading mb-0">My Applications</h1>
        <p class="text-muted-custom mt-2 mb-0">Track the status of the properties you've applied for.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success mb-4">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger mb-4">{{ session('error') }}</div>
    @endif

    <div class="row g-4">
        @forelse($applications as $application)
            <div class="col-12">
                <div class="application-card">
                    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
                        <div>
                            <p class="eyebrow mb-1">{{ ucfirst($application->property->property_type) }} · {{ $application->property->location }}</p>
                            <h3 class="h5 fw-bold mb-0">{{ $application->property->title }}</h3>
                            <p class="text-muted-custom small mt-1 mb-0">
                                MVR {{ number_format($application->property->monthly_rent, 0) }} / month
                            </p>
                        </div>
                        
                        @php
                            $statusClass = match ($application->status) {
                                'pending' => 'background: #fff6df; color: #b45309;',
                                'under_review' => 'background: #e7f1ff; color: #0a58ca;',
                                'approved' => 'background: #e5f5ec; color: #33825a;',
                                'rejected' => 'background: #ffdad6; color: #ba1a1a;',
                                'withdrawn' => 'background: #f1f4f8; color: #71829e;',
                                default => 'background: #f1f4f8; color: #71829e;',
                            };
                        @endphp
                        <span class="status-badge" style="{{ $statusClass }}">
                            {{ str_replace('_', ' ', $application->status) }}
                        </span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 pt-3 border-top">
                        <div class="small text-muted-custom">
                            <span class="material-symbols-outlined align-middle" style="font-size: 16px;">schedule</span>
                            Applied {{ $application->submitted_at->diffForHumans() }}
                        </div>
                        
                        <div class="d-flex gap-2 flex-wrap">
                            <a href="{{ route('client.applications.show', $application) }}" class="btn btn-sm btn-hr">
                                View Details 
                            </a>
                            <a href="{{ route('client.properties.show', $application->property) }}" class="btn btn-sm btn-outline-secondary">
                                View Property
                            </a>
                            
                            @if(in_array($application->status, ['pending', 'under_review']))
                                <form action="{{ route('client.applications.withdraw', $application) }}" method="POST" onsubmit="return confirm('Are you sure you want to withdraw this application?');">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        Withdraw
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-center py-5">
                <span class="material-symbols-outlined fs-1 text-muted-custom mb-3" style="display: block; opacity: 0.5;">assignment</span>
                <h3 class="h5 fw-bold">No applications yet</h3>
                <p class="text-muted-custom">Browse available properties and submit your first application.</p>
                <a href="{{ route('client.properties.index') }}" class="btn btn-hr mt-3">Browse Properties</a>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($applications->hasPages())
        <div class="mt-4 d-flex justify-content-center">
            {{ $applications->links() }}
        </div>
    @endif
</div>
@endsection