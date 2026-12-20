@extends('branch-manager.layouts.master')

@section('title', 'Branch Manager Dashboard')

@section('content')
    <div class="page-heading">
        <div class="eyebrow">Branch Management / Overview</div>

        <h1 class="page-title">Dashboard</h1>

        <p class="page-description">
            Oversee branch operations, staff performance, applications, leases, and financials.
        </p>
    </div>

    {{-- Primary statistics --}}
    <section class="stats-grid" aria-label="Branch overview">
        <article class="card metric-card">
            <div class="metric-heading">
                <span class="metric-label">Total Staff</span>
                <span class="metric-icon">
                    <span class="material-symbols-outlined">group</span>
                </span>
            </div>

            <div class="metric-value">{{ $totalStaff }}</div>

            <div class="metric-trend">
                <span class="status status-success">Active</span>
            </div>

            <div class="metric-footer">
                <span>Active team members</span>
                <strong>{{ $totalStaff }}</strong>
            </div>
        </article>

        <article class="card metric-card">
            <div class="metric-heading">
                <span class="metric-label">Applications</span>
                <span class="metric-icon">
                    <span class="material-symbols-outlined">assignment</span>
                </span>
            </div>

            <div class="metric-value">{{ $totalApplications }}</div>

            <div class="metric-trend">
                <span class="status status-success">
                    <span class="status-dot"></span>
                    {{ $pendingApplications }} pending review
                </span>
            </div>

            <div class="metric-footer">
                <span>Approved this week</span>
                <strong>{{ $approvedThisWeek }}</strong>
            </div>
        </article>

        <article class="card metric-card">
            <div class="metric-heading">
                <span class="metric-label">Active Leases</span>
                <span class="metric-icon">
                    <span class="material-symbols-outlined">history_edu</span>
                </span>
            </div>

            <div class="metric-value">{{ $activeLeases }}</div>

            <div class="metric-trend">
                <span class="status status-success">+{{ $newLeasesThisMonth }} this month</span>
            </div>

            <div class="metric-footer">
                <span>Expiring soon</span>
                <strong>{{ $expiringSoon }}</strong>
            </div>
        </article>

        <article class="card metric-card">
            <div class="metric-heading">
                <span class="metric-label">Payments & Finance</span>
                <span class="metric-icon">
                    <span class="material-symbols-outlined">payments</span>
                </span>
            </div>

            <div class="metric-value">MVR {{ number_format($collectedThisMonth, 0) }}</div>

            <div class="metric-trend">
                <span class="status status-success">
                    <span class="status-dot"></span>
                    Collected this month
                </span>
            </div>

            <div class="metric-footer">
                <span>Outstanding</span>
                <strong>MVR {{ number_format($outstanding, 0) }}</strong>
            </div>
        </article>

        <article class="card metric-card">
            <div class="metric-heading">
                <span class="metric-label">Maintenance</span>
                <span class="metric-icon">
                    <span class="material-symbols-outlined">build</span>
                </span>
            </div>

            <div class="metric-value">{{ $openMaintenance }}</div>

            <div class="metric-trend">
                <span class="status {{ $urgentMaintenance > 0 ? 'status-warning' : 'status-success' }}">
                    {{ $urgentMaintenance }} urgent
                </span>
            </div>

            <div class="metric-footer">
                <span>Open or in progress</span>
                <strong>{{ $openMaintenance }}</strong>
            </div>
        </article>

        <article class="card metric-card">
            <div class="metric-heading">
                <span class="metric-label">Completed Viewings</span>
                <span class="metric-icon">
                    <span class="material-symbols-outlined">event_available</span>
                </span>
            </div>

            <div class="metric-value">{{ $completedViewingsThisMonth }}</div>

            <div class="metric-trend">
                <span class="status status-success">This month</span>
            </div>

            <div class="metric-footer">
                <span>Branch occupancy</span>
                <strong>{{ $occupancyRate }}%</strong>
            </div>
        </article>
    </section>
@endsection