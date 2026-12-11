@extends('staff.layouts.master')

@section('title', 'Staff Dashboard')

@section('content')
    <div class="page-heading">
        <div class="eyebrow">Staff / Overview</div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-description">
            Monitor your assigned properties, viewings, leases, and client interactions.
        </p>
    </div>

    <section class="stats-grid" aria-label="Staff overview">
        <article class="card metric-card">
            <div class="metric-heading">
                <span class="metric-label">My Properties</span>
                <span class="metric-icon">
                    <span class="material-symbols-outlined">apartment</span>
                </span>
            </div>
            <div class="metric-value">{{ $myProperties }}</div>
            <div class="metric-trend">
                <span class="status status-success">In branch</span>
            </div>
            <div class="metric-footer">
                <span>Active listings</span>
                <strong>100%</strong>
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
                    {{ $pendingConfirmations }} scheduled today
                </span>
            </div>
            <div class="metric-footer">
                <span>Pending confirmations</span>
                <strong>0</strong>
            </div>
        </article>

        <article class="card metric-card">
            <div class="metric-heading">
                <span class="metric-label">My Clients</span>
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

        <article class="card metric-card">
            <div class="metric-heading">
                <span class="metric-label">My Leases</span>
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
                <span>Active tenants</span>
                <strong>0</strong>
            </div>
        </article>
    </section>
@endsection