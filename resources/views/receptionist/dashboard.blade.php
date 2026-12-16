@extends('receptionist.layouts.master')

@section('title', 'Receptionist Dashboard')

@section('content')
    <div class="page-heading">
        <div class="eyebrow">Front Desk / Overview</div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-description">
            Manage inquiries, appointments, viewings, and client directory requests.
        </p>
    </div>

    <section class="stats-grid" aria-label="Front desk overview">
        {{-- New Inquiries --}}
        <article class="card metric-card">
            <div class="metric-heading">
                <span class="metric-label">New Inquiries</span>
                <span class="metric-icon">
                    <span class="material-symbols-outlined">contact_support</span>
                </span>
            </div>
            <div class="metric-value">{{ $newInquiries }}</div>
            <div class="metric-trend">
                <span class="status status-success">0 today</span>
            </div>
            <div class="metric-footer">
                <span>Pending response</span>
                <strong>{{ $pendingInquiries }}</strong>
            </div>
        </article>

        {{-- Appointments --}}
        <article class="card metric-card">
            <div class="metric-heading">
                <span class="metric-label">Appointments</span>
                <span class="metric-icon">
                    <span class="material-symbols-outlined">calendar_today</span>
                </span>
            </div>
            <div class="metric-value">{{ $appointments }}</div>
            <div class="metric-trend">
                <span class="status status-success">
                    <span class="status-dot"></span>
                    0 scheduled today
                </span>
            </div>
            <div class="metric-footer">
                <span>Confirmed</span>
                <strong>{{ $confirmedAppointments }}</strong>
            </div>
        </article>

        {{-- Viewings --}}
        <article class="card metric-card">
            <div class="metric-heading">
                <span class="metric-label">Viewings</span>
                <span class="metric-icon">
                    <span class="material-symbols-outlined">visibility</span>
                </span>
            </div>
            <div class="metric-value">{{ $totalViewings }}</div>
            <div class="metric-trend">
                <span class="status status-success">In branch</span>
            </div>
            <div class="metric-footer">
                <span>Completed</span>
                <strong>{{ $completedViewings }}</strong>
            </div>
        </article>

        {{-- Directory Contacts --}}
        <article class="card metric-card">
            <div class="metric-heading">
                <span class="metric-label">Directory Contacts</span>
                <span class="metric-icon">
                    <span class="material-symbols-outlined">group</span>
                </span>
            </div>
            
            <div class="metric-value">{{ $directoryContacts }}</div>
            
            <div class="metric-trend">
                <span class="status status-success">Clients & Owners</span>
            </div>
            
            {{-- Split Footer --}}
            <div class="metric-footer" style="display: flex; gap: 2rem; border-top: 1px solid #eee5da; padding-top: 12px; margin-top: auto;">
                <div>
                    <span style="display: block; font-size: 10px; color: #71829e; text-transform: uppercase; font-weight: 800; letter-spacing: 0.05em;">Clients</span>
                    <strong style="font-size: 16px;">{{ $totalClients }}</strong>
                </div>
                <div>
                    <span style="display: block; font-size: 10px; color: #71829e; text-transform: uppercase; font-weight: 800; letter-spacing: 0.05em;">Owners</span>
                    <strong style="font-size: 16px;">{{ $totalOwners }}</strong>
                </div>
            </div>
        </article>
    </section>
@endsection