@extends('client.layouts.master')

@section('title', 'Client Home')

@section('activeNav', 'home')

@push('styles')
<style>
    .hero {
        position: relative;
        overflow: hidden;
        background: #e3d8ca;
        color: var(--hr-ink);
    }

    .hero-image {
        position: absolute;
        top: 2rem;
        right: max(2rem, calc((100vw - 1320px) / 2));
        bottom: 2rem;
        width: 34%;
        overflow: hidden;
        border-radius: 1.25rem;
    }

    .hero-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        opacity: .85;
    }

    .hero-image::after {
        position: absolute;
        inset: 0;
        background: linear-gradient(90deg, rgba(227, 216, 202, .6), transparent);
        content: "";
    }

    .hero h1 {
        max-width: 650px;
        font-size: clamp(2.5rem, 5vw, 4.5rem);
        line-height: 1.08;
    }

    .hero-copy {
        max-width: 520px;
        color: #6d5548;
        line-height: 1.8;
    }

    .property-card,
    .activity-card {
        height: 100%;
        overflow: hidden;
        border: 0;
        border-radius: 1rem;
        background: var(--hr-surface);
        color: var(--hr-ink);
        transition: transform .25s ease, box-shadow .25s ease;
    }

    .property-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 18px 45px rgba(10, 6, 4, .12);
    }

    .property-image-wrap {
        position: relative;
        overflow: hidden;
        aspect-ratio: 1 / 1;
        background: #e8dfd3;
    }

    .property-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform .4s ease;
    }

    .property-card:hover .property-image {
        transform: scale(1.04);
    }

    .availability-badge {
        position: absolute;
        top: 1rem;
        left: 1rem;
        padding: .45rem .75rem;
        border-radius: 50rem;
        background: rgba(255, 253, 248, .96);
        color: var(--hr-success);
        font-size: .7rem;
        font-weight: 800;
    }

    .property-label {
        color: var(--hr-primary);
        font-size: .75rem;
        font-weight: 800;
    }

    .property-location {
        display: flex;
        align-items: center;
        gap: .4rem;
        color: var(--hr-muted);
        font-size: .85rem;
    }

    .property-price {
        font-size: 1.1rem;
        font-weight: 800;
    }

    .property-price small {
        color: #8490a0;
        font-size: .72rem;
        font-weight: 500;
    }

    .activity-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        border-radius: .8rem;
        background: #eee3d5;
        color: #6b4937;
    }

    .activity-card .card-body {
        padding: 1.5rem;
    }

    .lease-card {
        background: var(--hr-accent);
    }

    .status-pill {
        padding: .35rem .6rem;
        border-radius: 50rem;
        background: #eee6db;
        color: var(--hr-muted);
        font-size: .65rem;
        font-weight: 800;
        letter-spacing: .04em;
        text-transform: uppercase;
    }

    .status-pill.success {
        background: #e5f5ec;
        color: var(--hr-success);
    }

    @media (max-width: 991.98px) {
        .hero-image {
            display: none;
        }
    }
</style>
@endpush

@section('content')
    <!-- Hero -->
    <section class="hero">
        <div class="hero-image" aria-hidden="true">
            <img src="{{ asset(\App\Models\Entity\Property::DEFAULT_IMAGES[0]) }}" alt="">
        </div>

        <div class="container-xxl position-relative px-3 px-lg-4 py-5">
            <div class="col-lg-7 py-lg-4">
                <p class="eyebrow mb-3">Find your space</p>
                <h1 class="fw-bold mb-4">A home that fits your life.</h1>
                <p class="hero-copy fs-6 mb-0">
                    Discover verified homes across Malé, Hulhumalé and Villingili, with every step of your rental in one place.
                </p>
                <a class="btn btn-hr rounded-pill px-4 py-3 mt-4" href="{{ url('/client/properties') }}">Explore properties</a>
            </div>
        </div>
    </section>

    <div class="container-xxl px-3 px-lg-4 py-5">
        <!-- Recommended properties -->
        <section aria-labelledby="recommended-heading">
            <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
                <div>
                    <h2 class="section-heading mb-1" id="recommended-heading">Recommended properties</h2>
                    <p class="text-muted-custom mb-0 small">Homes you might like</p>
                </div>
                <a class="text-link d-none d-sm-inline-flex" href="{{ url('/client/properties') }}">
                    View all homes <span aria-hidden="true">→</span>
                </a>
            </div>

            <div class="row g-4">
                @forelse($recommendedProperties as $property)
                    <div class="col-md-6 col-xl-4">
                        <article class="card property-card">
                            <div class="property-image-wrap">
                                <img class="property-image" src="{{ $property->image_url }}" alt="{{ $property->title }} interior">
                                
                                <span class="availability-badge">Available now</span>
                                
                            </div>
                            <div class="card-body p-4">
                                <p class="property-label mb-1">{{ $property->bedrooms }} bedrooms · {{ ucfirst($property->property_type) }}</p>
                                <h3 class="h5 fw-bold mb-2">{{ $property->title }}</h3>
                                <p class="property-location mb-0">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0z"></path><circle cx="12" cy="10" r="2.5"></circle>
                                    </svg>
                                    {{ $property->location }}
                                </p>
                                <div class="d-flex align-items-center justify-content-between gap-3 border-top mt-4 pt-3">
                                    <p class="property-price mb-0">MVR {{ number_format($property->monthly_rent, 0) }} <small>/ month</small></p>
                                    <a class="btn btn-hr rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px;" href="{{ route('client.properties.show', $property) }}" aria-label="View {{ $property->title }}">→</a>
                                </div>
                            </div>
                        </article>
                    </div>
                @empty
                    <div class="col-12">
                        <p class="text-muted-custom">No properties available at the moment.</p>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- AUTHENTICATED CLIENT ACTIVITY ONLY --}}
        @auth
            <!-- Client activity -->
            <section class="mt-5 pt-lg-4" aria-labelledby="activity-heading">
                <div class="mb-4">
                    <h2 class="section-heading mb-1" id="activity-heading">Your activity</h2>
                    <p class="text-muted-custom small mb-0">A quick look at your applications, viewings and lease.</p>
                </div>

                <div class="row g-4">
                    <!-- Applications -->
                    <div class="col-lg-3 col-md-6">
                        <article class="card activity-card">
                            <div class="card-body">
                                <div class="d-flex align-items-start justify-content-between">
                                    <span class="activity-icon" aria-hidden="true">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z"></path>
                                        </svg>
                                    </span>
                                    
                                    @php
                                        $appCount = Auth::user()->clientProfile->applications()->count();
                                    @endphp
                                    
                                    @if($appCount > 0)
                                        <span class="status-pill success">Active</span>
                                    @else
                                        <span class="status-pill">None</span>
                                    @endif
                                </div>
                                <p class="text-muted-custom small fw-bold mt-4 mb-1">Total applications</p>
                                <p class="display-6 fw-bold mb-0">{{ $appCount }}</p>
                                <a class="text-link mt-4" href="{{ route('client.applications.index') }}">
                                    View applications <span aria-hidden="true">→</span>
                                </a>
                            </div>
                        </article>
                    </div>

                    <!-- Viewing -->
                    <div class="col-lg-4 col-md-6">
                        <article class="card activity-card">
                            <div class="card-body">
                                <div class="d-flex align-items-start justify-content-between">
                                    <span class="activity-icon" aria-hidden="true">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                                            <path d="M16 2v4M8 2v4M3 10h18"></path>
                                        </svg>
                                    </span>
                                    <span class="status-pill">None</span>
                                </div>
                                <p class="text-muted-custom small fw-bold mt-4 mb-1">Upcoming viewing</p>
                                <p class="h5 fw-bold mb-2">No viewings scheduled</p>
                                <span class="text-muted small mt-4 d-block">Coming soon</span>
                            </div>
                        </article>
                    </div>

                    <!-- Current lease -->
                    <div class="col-lg-5">
                        @php
                            $leaseCount = isset($activeLeases) ? $activeLeases->count() : ($currentLease ? 1 : 0);
                        @endphp
                        <article class="card activity-card lease-card">
                            <div class="card-body">
                                <div class="d-flex align-items-start justify-content-between">
                                    <span class="activity-icon" style="background: rgba(67, 45, 36, .1); color: var(--hr-primary);" aria-hidden="true">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="m3 11 9-8 9 8"></path><path d="M5 10v10h14V10M9 20v-6h6v6"></path>
                                        </svg>
                                    </span>
                                    @if ($leaseCount === 1)
                                        <span class="status-pill success">Active Lease</span>
                                    @elseif ($leaseCount > 1)
                                        <span class="status-pill success">{{ $leaseCount }} Active Leases</span>
                                    @else
                                        <span class="status-pill">No Active Lease</span>
                                    @endif
                                </div>

                                @if ($leaseCount === 1 && $currentLease)
                                    <p class="small fw-bold mb-1 mt-3" style="color: #6d5548;">Current lease</p>
                                    <h3 class="h5 fw-bold mb-1">{{ $currentLease->property->title ?? 'Leased Property' }}</h3>
                                    <p class="small mb-0" style="color: #6d5548;">
                                        MVR {{ number_format((float) $currentLease->monthly_rent, 0) }}/mo
                                        · Until {{ optional($currentLease->end_date)->format('d M Y') }}
                                    </p>
                                    <a class="text-link mt-4" href="{{ route('client.payments.show', $currentLease) }}">
                                        View leased property &amp; payments <span aria-hidden="true">→</span>
                                    </a>
                                @elseif ($leaseCount > 1)
                                    <p class="small fw-bold mb-1 mt-3" style="color: #6d5548;">Current leases</p>
                                    <h3 class="h5 fw-bold mb-1">{{ $leaseCount }} Leased Properties</h3>
                                    <p class="small mb-0" style="color: #6d5548;">
                                        You currently have {{ $leaseCount }} active leases.
                                    </p>
                                    <a class="text-link mt-4" href="{{ route('client.payments.index') }}">
                                        View leased properties <span aria-hidden="true">→</span>
                                    </a>
                                @else
                                    <p class="small fw-bold mb-1 mt-3" style="color: #6d5548;">Current lease</p>
                                    <h3 class="h5 fw-bold mb-2">None</h3>
                                    <p class="small mb-0" style="color: #6d5548;">You do not have an active lease yet.</p>
                                    <a class="text-link mt-4" href="{{ route('client.properties.index') }}">
                                        Browse properties <span aria-hidden="true">→</span>
                                    </a>
                                @endif
                            </div>
                        </article>
                    </div>
                </div>
            </section>
        @endauth
    </div>
@endsection