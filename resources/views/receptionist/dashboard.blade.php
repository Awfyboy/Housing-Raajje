@extends('receptionist.layouts.master')

@section('title', 'Receptionist Dashboard')

@section('content')
    @include('components.internal-dashboard-styles')

    <div class="internal-dashboard">
        <div class="page-heading">
            <div class="eyebrow">Front Desk / Overview</div>
            <h1 class="page-title">Dashboard</h1>
            <p class="page-description">
                Manage inquiries, appointments, viewings, and client directory requests.
            </p>
        </div>

        <section class="dashboard-group" aria-labelledby="receptionist-front-desk-heading">
            <header class="dashboard-group-heading">
                <h2 class="dashboard-group-title" id="receptionist-front-desk-heading">Front desk activity</h2>
                <p class="dashboard-group-description">Branch inquiries, scheduled appointments, and completed viewings.</p>
            </header>
            <div class="stats-grid" aria-label="Front desk activity">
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
                        <span class="status status-success">{{ $inquiriesToday }} new today</span>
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
                            {{ $appointmentsToday }} scheduled today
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
                        <span class="metric-label">Branch Viewings</span>
                        <span class="metric-icon">
                            <span class="material-symbols-outlined">visibility</span>
                        </span>
                    </div>
                    <div class="metric-value">{{ $totalViewings }}</div>
                    <div class="metric-trend">
                        <span class="status status-success">All statuses</span>
                    </div>
                    <div class="metric-footer">
                        <span>Completed viewings</span>
                        <strong>{{ $completedViewings }}</strong>
                    </div>
                </article>
            </div>
        </section>

        <section class="dashboard-group" aria-labelledby="receptionist-directory-heading">
            <header class="dashboard-group-heading">
                <h2 class="dashboard-group-title" id="receptionist-directory-heading">Branch directory</h2>
                <p class="dashboard-group-description">Properties and contacts available to the front desk.</p>
            </header>
            <div class="stats-grid stats-grid-two" aria-label="Branch directory">
                <article class="card metric-card">
                    <div class="metric-heading">
                        <span class="metric-label">Branch Properties</span>
                        <span class="metric-icon">
                            <span class="material-symbols-outlined">apartment</span>
                        </span>
                    </div>
                    <div class="metric-value">{{ $totalProperties }}</div>
                    <div class="metric-trend">
                        <span class="status status-success">Property directory</span>
                    </div>
                    <div class="metric-footer">
                        <span>Properties you can view</span>
                        <strong>{{ $totalProperties }}</strong>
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
                    <div class="metric-footer metric-footer-split">
                        <div>
                            <span>Clients</span>
                            <strong>{{ $totalClients }}</strong>
                        </div>
                        <div>
                            <span>Owners</span>
                            <strong>{{ $totalOwners }}</strong>
                        </div>
                    </div>
                </article>
            </div>
        </section>
    </div>
@endsection