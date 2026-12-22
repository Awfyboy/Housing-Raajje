@extends('staff.layouts.master')

@section('title', 'Staff Dashboard')

@section('content')
    @include('components.internal-dashboard-styles')

    <div class="internal-dashboard">
        <div class="page-heading">
            <div class="eyebrow">Staff / Overview</div>
            <h1 class="page-title">Dashboard</h1>
            <p class="page-description">
                Monitor branch properties, assigned viewings, applications, leases, and operations.
            </p>
        </div>

        <section class="dashboard-group" aria-labelledby="staff-portfolio-heading">
            <header class="dashboard-group-heading">
                <h2 class="dashboard-group-title" id="staff-portfolio-heading">Portfolio &amp; client activity</h2>
                <p class="dashboard-group-description">Branch properties, your viewings, and active client applications.</p>
            </header>
            <div class="stats-grid" aria-label="Portfolio and schedule">
                <article class="card metric-card">
                    <div class="metric-heading">
                        <span class="metric-label">Branch Properties</span>
                        <span class="metric-icon">
                            <span class="material-symbols-outlined">apartment</span>
                        </span>
                    </div>
                    <div class="metric-value">{{ $myProperties }}</div>
                    <div class="metric-trend">
                        <span class="status status-success">In your branch</span>
                    </div>
                    <div class="metric-footer">
                        <span>Available listings</span>
                        <strong>{{ $availableProperties }}</strong>
                    </div>
                </article>

                <article class="card metric-card">
                    <div class="metric-heading">
                        <span class="metric-label">My Viewings</span>
                        <span class="metric-icon">
                            <span class="material-symbols-outlined">calendar_today</span>
                        </span>
                    </div>
                    <div class="metric-value">{{ $myViewings }}</div>
                    <div class="metric-trend">
                        <span class="status status-success">
                            <span class="status-dot"></span>
                            {{ $viewingsToday }} scheduled today
                        </span>
                    </div>
                    <div class="metric-footer">
                        <span>Pending confirmations</span>
                        <strong>{{ $pendingConfirmations }}</strong>
                    </div>
                </article>

                <article class="card metric-card">
                    <div class="metric-heading">
                        <span class="metric-label">Branch Clients</span>
                        <span class="metric-icon">
                            <span class="material-symbols-outlined">group</span>
                        </span>
                    </div>
                    <div class="metric-value">{{ $myClients }}</div>
                    <div class="metric-trend">
                        <span class="status status-success">In branch</span>
                    </div>
                    <div class="metric-footer">
                        <span>Active applications</span>
                        <strong>{{ $activeApplications }}</strong>
                    </div>
                </article>
            </div>
        </section>

        <section class="dashboard-group" aria-labelledby="staff-operations-heading">
            <header class="dashboard-group-heading">
                <h2 class="dashboard-group-title" id="staff-operations-heading">Leases &amp; work queues</h2>
                <p class="dashboard-group-description">Contract status and branch tasks that need review or follow-up.</p>
            </header>
            <div class="stats-grid" aria-label="Leases and work queues">
                <article class="card metric-card">
                    <div class="metric-heading">
                        <span class="metric-label">Active Leases</span>
                        <span class="metric-icon">
                            <span class="material-symbols-outlined">history_edu</span>
                        </span>
                    </div>
                    <div class="metric-value">{{ $myLeases }}</div>
                    <div class="metric-trend">
                        <span class="status status-success">
                            <span class="status-dot"></span>
                            {{ $expiringSoon }} expiring soon
                        </span>
                    </div>
                    <div class="metric-footer">
                        <span>Awaiting signatures</span>
                        <strong>{{ $leasesAwaitingSignatures }}</strong>
                    </div>
                </article>

                <article class="card metric-card">
                    <div class="metric-heading">
                        <span class="metric-label">Open Maintenance</span>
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
                        <span class="metric-label">Payments to Verify</span>
                        <span class="metric-icon">
                            <span class="material-symbols-outlined">payments</span>
                        </span>
                    </div>
                    <div class="metric-value">{{ $paymentsAwaitingVerification }}</div>
                    <div class="metric-trend">
                        <span class="status status-neutral">Branch-wide</span>
                    </div>
                    <div class="metric-footer">
                        <span>References submitted</span>
                        <strong>{{ $paymentsAwaitingVerification }}</strong>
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

                <article class="card metric-card">
                    <div class="metric-heading">
                        <span class="metric-label">My Support Tickets</span>
                        <span class="metric-icon">
                            <span class="material-symbols-outlined">support_agent</span>
                        </span>
                    </div>
                    <div class="metric-value">{{ $mySupportTickets }}</div>
                    <div class="metric-trend">
                        <span class="status status-neutral">Assigned to you</span>
                    </div>
                    <div class="metric-footer">
                        <span>Awaiting resolution</span>
                        <strong>{{ $mySupportTickets }}</strong>
                    </div>
                </article>
            </div>
        </section>
    </div>
@endsection