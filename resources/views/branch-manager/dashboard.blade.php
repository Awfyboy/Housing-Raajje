@extends('branch-manager.layouts.master')

@section('title', 'Branch Manager Dashboard')

@section('content')
    @include('components.internal-dashboard-styles')

    <div class="internal-dashboard">
        <div class="page-heading">
            <div class="eyebrow">Branch Management / Overview</div>

            <h1 class="page-title">Dashboard</h1>

            <p class="page-description">
                Oversee branch operations, staff performance, applications, leases, and financials.
            </p>
        </div>

        <section class="dashboard-group" aria-labelledby="branch-people-heading">
            <header class="dashboard-group-heading">
                <h2 class="dashboard-group-title" id="branch-people-heading">People &amp; property</h2>
                <p class="dashboard-group-description">Branch team, contacts, inventory, and pending registrations.</p>
            </header>
            <div class="stats-grid stats-grid-two" aria-label="People and property">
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
                        <span class="metric-label">Clients &amp; Owners</span>
                        <span class="metric-icon">
                            <span class="material-symbols-outlined">groups</span>
                        </span>
                    </div>

                    <div class="metric-value">{{ $totalClients + $totalOwners }}</div>

                    <div class="metric-trend">
                        <span class="status status-success">Branch directory</span>
                    </div>

                    <div class="metric-footer">
                        <span>Clients {{ $totalClients }}</span>
                        <strong>Owners {{ $totalOwners }}</strong>
                    </div>
                </article>

                <article class="card metric-card">
                    <div class="metric-heading">
                        <span class="metric-label">Properties</span>
                        <span class="metric-icon">
                            <span class="material-symbols-outlined">apartment</span>
                        </span>
                    </div>

                    <div class="metric-value">{{ $totalProperties }}</div>

                    <div class="metric-trend">
                        <span class="status status-success">In this branch</span>
                    </div>

                    <div class="metric-footer">
                        <span>Occupancy</span>
                        <strong>{{ $occupancyRate }}%</strong>
                    </div>
                </article>

                <article class="card metric-card">
                    <div class="metric-heading">
                        <span class="metric-label">Property Registrations</span>
                        <span class="metric-icon">
                            <span class="material-symbols-outlined">fact_check</span>
                        </span>
                    </div>

                    <div class="metric-value">{{ $pendingRegistrations }}</div>

                    <div class="metric-trend">
                        <span class="status status-neutral">Pending review</span>
                    </div>

                    <div class="metric-footer">
                        <span>Awaiting approval</span>
                        <strong>{{ $pendingRegistrations }}</strong>
                    </div>
                </article>
            </div>
        </section>

        <section class="dashboard-group" aria-labelledby="branch-leasing-heading">
            <header class="dashboard-group-heading">
                <h2 class="dashboard-group-title" id="branch-leasing-heading">Applications &amp; finance</h2>
                <p class="dashboard-group-description">Review activity, lease status, and payment health.</p>
            </header>
            <div class="stats-grid" aria-label="Applications and finance">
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
                        <span class="status status-success">
                            +{{ $newLeasesThisMonth }} this month · {{ $leasesAwaitingSignatures }} pending signatures
                        </span>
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
                        <span>Outstanding · MVR {{ number_format($outstanding, 0) }}</span>
                        <strong>{{ $paymentsAwaitingVerification }} to verify</strong>
                    </div>
                </article>
            </div>
        </section>

        <section class="dashboard-group" aria-labelledby="branch-operations-heading">
            <header class="dashboard-group-heading">
                <h2 class="dashboard-group-title" id="branch-operations-heading">Branch operations</h2>
                <p class="dashboard-group-description">Maintenance, viewings, and support requiring attention.</p>
            </header>
            <div class="stats-grid stats-grid-two" aria-label="Branch operations">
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
                        <span class="metric-label">Upcoming Viewings</span>
                        <span class="metric-icon">
                            <span class="material-symbols-outlined">event</span>
                        </span>
                    </div>

                    <div class="metric-value">{{ $upcomingViewingsCount }}</div>

                    <div class="metric-trend">
                        <span class="status status-success">{{ $viewingsToday }} today</span>
                    </div>

                    <div class="metric-footer">
                        <span>Scheduled or confirmed</span>
                        <strong>{{ $upcomingViewingsCount }}</strong>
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
                        <span>Properties occupied</span>
                        <strong>{{ $occupiedProperties }}</strong>
                    </div>
                </article>

                <article class="card metric-card">
                    <div class="metric-heading">
                        <span class="metric-label">Open Support Tickets</span>
                        <span class="metric-icon">
                            <span class="material-symbols-outlined">support_agent</span>
                        </span>
                    </div>

                    <div class="metric-value">{{ $openSupportTickets }}</div>

                    <div class="metric-trend">
                        <span class="status {{ $urgentSupportTickets > 0 ? 'status-warning' : 'status-success' }}">
                            {{ $urgentSupportTickets }} urgent
                        </span>
                    </div>

                    <div class="metric-footer">
                        <span>Awaiting resolution</span>
                        <strong>{{ $openSupportTickets }}</strong>
                    </div>
                </article>
            </div>
        </section>
    </div>
@endsection