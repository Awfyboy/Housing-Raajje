
@extends('owner.layouts.master')

@section('title', 'Owner Dashboard')

@section('activeNav', 'dashboard')

@section('content')
<div class="page-container page-content">

    <!-- Welcome heading and primary action -->
    <section class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4 mb-lg-5">
        <div>
            <p class="eyebrow mb-2">Overview &amp; Portfolio Pulse</p>
            <h1 class="section-heading mb-2">
                Good morning, {{ Auth::user()->name }}
            </h1>
            <p class="text-muted-custom mb-0">
                Here's an overview of your properties and rental activity.
            </p>
        </div>

        <a href="{{ url('/owner/properties/create') }}" class="btn-hr align-self-start align-self-md-auto">
            <span class="material-symbols-outlined">add_circle</span>
            Register Property
        </a>
    </section>

    <!-- Key metrics -->
    <section class="row g-3 g-xl-4 mb-4 mb-lg-5">

        <!-- Total properties -->
        <div class="col-12 col-md-4">
            <article class="hr-card">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <span class="eyebrow">Total Properties</span>
                    <span class="material-symbols-outlined text-muted-custom fs-4">
                        apartment
                    </span>
                </div>

                <div class="mt-4 d-flex align-items-baseline gap-2">
                    <span class="metric-value">{{ $totalProperties }}</span>
                    <span class="small text-muted-custom">units listed</span>
                </div>

                <div class="d-flex align-items-center gap-2 mt-3 pt-3 border-top">
                    <span class="material-symbols-outlined text-caption-custom">
                        pin_drop
                    </span>
                    <span class="small text-muted-custom">
                        {{ $propertyLocations ?: 'No locations recorded yet' }}
                    </span>
                </div>
            </article>
        </div>

        <!-- Active rentals -->
        <div class="col-12 col-md-4">
            <article class="hr-card">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <span class="eyebrow">Active Rentals</span>
                    <span class="status-pill">
                        <span class="status-dot"></span>
                        {{ $occupancyRate }}% Occupancy
                    </span>
                </div>

                <div class="mt-4 d-flex align-items-baseline gap-2">
                    <span class="metric-value">{{ $activeRentals }}</span>
                    <span class="small text-muted-custom">active tenancies</span>
                </div>

                <div class="d-flex align-items-center gap-2 mt-3 pt-3 border-top">
                    <span class="material-symbols-outlined text-caption-custom">
                        key
                    </span>
                    <span class="small text-muted-custom">
                        {{ $availableUnits }} available {{ \Illuminate\Support\Str::plural('unit', $availableUnits) }}
                    </span>
                </div>
            </article>
        </div>

        <!-- Monthly income -->
        <div class="col-12 col-md-4">
            <article class="hr-card">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <span class="eyebrow">Monthly Income</span>
                    @if ($monthlyIncomeChange !== null)
                        <span class="small fw-bold {{ $monthlyIncomeChange >= 0 ? 'text-success' : 'text-danger' }}">
                            <span class="material-symbols-outlined align-middle fs-6">
                                {{ $monthlyIncomeChange >= 0 ? 'trending_up' : 'trending_down' }}
                            </span>
                            {{ $monthlyIncomeChange > 0 ? '+' : '' }}{{ number_format($monthlyIncomeChange, 1) }}% vs last month
                        </span>
                    @else
                        <span class="small text-muted-custom">No prior-month comparison</span>
                    @endif
                </div>

                <div class="mt-4">
                    <span class="metric-value fs-2">MVR {{ number_format($monthlyIncome, 0) }}</span>
                </div>

                <div class="d-flex align-items-center gap-2 mt-3 pt-3 border-top">
                    <span class="material-symbols-outlined text-caption-custom">
                        event_available
                    </span>
                    <span class="small text-muted-custom">
                        {{ number_format($monthlyRentPaymentCount) }} rent {{ \Illuminate\Support\Str::plural('payment', $monthlyRentPaymentCount) }} collected this month
                    </span>
                </div>
            </article>
        </div>
    </section>

    <!-- Rental income and property status -->
    <section class="row g-3 g-xl-4 mb-4 mb-lg-5">

        <!-- Rental income chart -->
        <div class="col-12 col-lg-8">
            <article class="hr-card">
                <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                    <div>
                        <h2 class="hr-card-title">Rental Income</h2>
                        <p class="small text-muted-custom mb-0">
                            Rent payments recorded over the last six months
                        </p>
                    </div>

                    <span class="eyebrow">Last 6 Months</span>
                </div>

                <div class="mt-4">
                    <div class="chart-scroll">
                        <div
                            class="d-flex align-items-end justify-content-around gap-3"
                            style="min-width: 500px; height: 220px;"
                            role="img"
                            aria-label="Rent collected by month for the last six months"
                        >
                            @foreach ($monthlyIncomeData as $month)
                                <div class="d-flex flex-column align-items-center justify-content-end gap-2 h-100 flex-fill">
                                    <span class="small text-muted-custom">MVR {{ number_format($month['amount'], 0) }}</span>
                                    <div
                                        class="w-50 rounded-top"
                                        style="height: {{ $month['height'] }}%; min-height: {{ $month['amount'] > 0 ? '4px' : '0' }}; background: var(--hr-primary);"
                                    ></div>
                                    <span class="small text-muted-custom">{{ $month['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="soft-panel p-3 mt-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
                    <div class="small text-muted-custom">
                        <span class="material-symbols-outlined align-middle text-success me-1">
                            verified
                        </span>
                        Rent collected this year:
                        <strong class="text-dark">MVR {{ number_format($totalCollectedYtd, 0) }}</strong>
                    </div>

                    <span class="small fw-bold text-success">
                        {{ $onTimePaymentRate }}% on-time rent payment rate
                    </span>
                </div>
            </article>
        </div>

        <!-- Property status -->
        <div class="col-12 col-lg-4">
            <article class="hr-card">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <h2 class="hr-card-title">Property Status</h2>
                    <span class="eyebrow">{{ $totalProperties }} Total</span>
                </div>

                <p class="small text-muted-custom mb-0">
                    Live occupancy breakdown
                </p>

                <div
                    class="d-flex gap-1 rounded-pill overflow-hidden p-1 mt-4"
                    style="height: 16px; background: var(--hr-surface-input);"
                    role="img"
                    aria-label="Property status breakdown"
                >
                    @foreach ($propertyStatusBreakdown as $status)
                        @if ($status['percentage'] > 0)
                            <div
                                class="rounded-pill"
                                style="width: {{ $status['percentage'] }}%; background: {{ $status['color'] }};"
                                title="{{ $status['label'] }}: {{ $status['count'] }}"
                            ></div>
                        @endif
                    @endforeach
                </div>

                <div class="d-grid gap-2 mt-4">
                    @foreach ($propertyStatusBreakdown as $status)
                        <div class="soft-panel p-3 d-flex align-items-center justify-content-between gap-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="rounded-circle" style="width: 10px; height: 10px; background: {{ $status['color'] }};"></span>
                                <div>
                                    <div class="fw-bold small">{{ $status['label'] }}</div>
                                    <div class="text-muted-custom small">
                                        {{ $status['percentage'] }}% of portfolio
                                    </div>
                                </div>
                            </div>
                            <span class="fw-bold fs-5">{{ $status['count'] }}</span>
                        </div>
                    @endforeach
                </div>
            </article>
        </div>
    </section>

    <!-- Viewing reports -->
    <section class="mb-4 mb-lg-5" aria-labelledby="viewing-reports-heading">
        <div class="d-flex flex-column flex-sm-row align-items-sm-end justify-content-between gap-3 mb-3">
            <div>
                <p class="eyebrow mb-2">Apartment Viewing &amp; Lead Management</p>
                <h2 id="viewing-reports-heading" class="section-heading">Viewing reports</h2>
                <p class="small text-muted-custom mb-0">
                    Staff-escorted completed viewings across your properties.
                </p>
            </div>

            <a href="{{ route('owner.viewings.index') }}" class="text-link-hr">
                View all viewings
                <span class="material-symbols-outlined">arrow_forward</span>
            </a>
        </div>

        <div class="row g-3 g-xl-4">
            <div class="col-12 col-md-4">
                <article class="hr-card h-100">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <span class="eyebrow">Total View Counter</span>
                        <span class="material-symbols-outlined text-muted-custom fs-4">visibility</span>
                    </div>
                    <div class="mt-4 d-flex align-items-baseline gap-2">
                        <span class="metric-value">{{ $totalViewings }}</span>
                        <span class="small text-muted-custom">escorted visits</span>
                    </div>
                    <p class="small text-muted-custom mt-3 mb-0">
                        Completed appointments recorded by staff.
                    </p>
                </article>
            </div>

            <div class="col-12 col-md-8">
                <article class="hr-card h-100">
                    <h3 class="hr-card-title mb-2">Reasons clients did not proceed</h3>
                    <p class="small text-muted-custom mb-4">
                        Percentages are based on all completed, staff-escorted viewings.
                    </p>

                    @forelse ($viewingReasonStats as $stat)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between gap-3 small mb-1">
                                <span>{{ $stat['label'] }}</span>
                                <span class="fw-bold">{{ $stat['percentage'] }}% ({{ $stat['count'] }})</span>
                            </div>
                            <div
                                class="progress"
                                role="progressbar"
                                aria-label="{{ $stat['label'] }}"
                                aria-valuenow="{{ $stat['percentage'] }}"
                                aria-valuemin="0"
                                aria-valuemax="100"
                            >
                                <div class="progress-bar" style="width: {{ $stat['percentage'] }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted-custom mb-0">No categorized feedback has been recorded yet.</p>
                    @endforelse
                </article>
            </div>

            <div class="col-12">
                <article class="hr-card">
                    <h3 class="hr-card-title mb-3">Anonymized viewing timeline</h3>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Visit date</th>
                                    <th scope="col">Property</th>
                                    <th scope="col">Feedback reason</th>
                                    <th scope="col">Staff notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($viewingTimeline as $viewing)
                                    <tr>
                                        <td>{{ ($viewing->completed_at ?? $viewing->scheduled_at)->format('d M Y, h:i A') }}</td>
                                        <td>{{ $viewing->application?->property?->title ?? 'Property unavailable' }}</td>
                                        <td>
                                            @if ($viewing->feedback?->reason_category)
                                                {{ \App\Models\Entity\ViewingFeedback::REJECTION_REASONS[$viewing->feedback->reason_category] ?? 'Other' }}
                                            @else
                                                <span class="text-muted-custom">—</span>
                                            @endif
                                        </td>
                                        <td>{{ $viewing->feedback?->comments ?: 'No staff notes recorded.' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-muted-custom">
                                            There are no completed viewings for your properties yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <!-- My properties -->
    <section class="mb-4 mb-lg-5">
        <div class="d-flex align-items-end justify-content-between gap-3 mb-3">
            <div>
                <p class="eyebrow mb-2">Portfolio</p>
                <h2 class="section-heading">My Properties</h2>
            </div>

            <a href="{{ url('/owner/properties') }}" class="text-link-hr">
                View All ({{ $totalProperties }})
                <span class="material-symbols-outlined">arrow_forward</span>
            </a>
        </div>

        @forelse ($properties as $property)
            <article class="hr-card property-card mb-3">
                <div class="row g-4">
                    <div class="col-12 col-md-4 col-xl-3">
                        <div class="property-image-wrap">
                            <img
                                src="{{ $property->image_url }}"
                                alt="Property image for {{ $property->title }}"
                                class="property-image"
                            >
                            <span class="image-label">{{ str_replace('_', ' ', strtoupper($property->status)) }}</span>
                        </div>
                    </div>

                    <div class="col-12 col-md-8 col-xl-9 d-flex flex-column justify-content-between gap-3">
                        <div>
                            <p class="small text-caption-custom mb-2">
                                <span class="material-symbols-outlined align-middle fs-6">pin_drop</span>
                                {{ $property->location ?: ($property->branch?->name ?? 'Location not set') }}
                            </p>
                            <h3 class="font-display fs-4 mb-2">{{ $property->title }}</h3>
                            <p class="small text-muted-custom mb-0">{{ $property->description }}</p>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <span class="detail-chip">
                                <span class="material-symbols-outlined">bed</span>
                                {{ $property->bedrooms }} {{ \Illuminate\Support\Str::plural('Bedroom', $property->bedrooms) }}
                            </span>
                            <span class="detail-chip">
                                <span class="material-symbols-outlined">bathtub</span>
                                {{ $property->bathrooms }} {{ \Illuminate\Support\Str::plural('Bathroom', $property->bathrooms) }}
                            </span>
                            <span class="detail-chip">
                                <span class="material-symbols-outlined">apartment</span>
                                {{ ucfirst($property->property_type) }}
                            </span>
                        </div>

                        <div class="d-flex flex-column flex-sm-row align-items-sm-end justify-content-between gap-3 pt-3 border-top">
                            <div>
                                <p class="eyebrow mb-1">Listed Rental Rate</p>
                                <div class="fs-5 fw-bold">
                                    MVR {{ number_format((float) $property->monthly_rent, 0) }}
                                    <span class="small fw-normal text-muted-custom">/ month</span>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('owner.properties.index') }}" class="btn-hr btn-hr-light">
                                    Manage Listing
                                </a>
                                <a href="{{ route('owner.properties.show', $property) }}" class="btn-hr">
                                    View Property
                                    <span class="material-symbols-outlined">arrow_forward</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <article class="hr-card">
                <p class="text-muted-custom mb-0">You have not registered any properties yet.</p>
            </article>
        @endforelse
    </section>

    <!-- Upcoming alerts -->
    <section>
        <article class="hr-card">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-caption-custom fs-4">
                        notification_important
                    </span>
                    <h2 class="hr-card-title mb-0">Upcoming &amp; Attention</h2>
                </div>

                <span class="alert-label {{ $upcomingAlerts->isNotEmpty() ? 'alert-label-danger' : '' }}">
                    {{ $upcomingAlerts->count() }} {{ \Illuminate\Support\Str::plural('alert', $upcomingAlerts->count()) }}
                </span>
            </div>

            <div class="d-grid gap-3">
                @forelse ($upcomingAlerts as $alert)
                    <div class="alert-row">
                        <span class="alert-icon">
                            <span class="material-symbols-outlined">{{ $alert['icon'] }}</span>
                        </span>

                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <h3 class="font-body fw-bold fs-6 mb-0">{{ $alert['title'] }}</h3>
                                <span class="alert-label {{ $alert['severity'] === 'urgent' ? 'alert-label-danger' : '' }}">
                                    {{ $alert['badge'] }}
                                </span>
                            </div>

                            <p class="small text-muted-custom mt-2 mb-0">{{ $alert['description'] }}</p>
                            <a href="{{ $alert['url'] }}" class="text-link-hr small mt-2">View details</a>
                        </div>
                    </div>
                @empty
                    <p class="text-muted-custom mb-0">
                        No upcoming viewings, lease expirations, or open maintenance items need attention.
                    </p>
                @endforelse
            </div>
        </article>
    </section>

</div>
@endsection

@push('styles')
<style>
    .chart-scroll {
        width: 100%;
        overflow-x: auto;
    }
</style>
@endpush