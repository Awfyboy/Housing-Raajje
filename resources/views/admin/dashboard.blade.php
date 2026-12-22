@extends('admin.layouts.master')

@section('title', 'Admin Dashboard')

@section('content')
    <div class="page-heading">
        <div class="eyebrow">Administration / Overview</div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-description">
            Monitor users, property activity, and operational work across all branches.
        </p>
    </div>

    {{--Pending Requests Alert --}}
    @if($pendingRequestsCount > 0)
        <div class="card mb-4" style="border-color: #ffda6a; background: #fffdf5; padding: 1rem 1.5rem;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <strong style="color: #b45309;">{{ $pendingRequestsCount }} pending request(s)</strong>
                    <p style="margin: 0; font-size: 12px; color: #a0aec0;">Staff members are waiting for approval.</p>
                </div>
                <a href="{{ route('admin.users.requests') }}" class="btn btn-primary" style="padding: 0.5rem 1rem; min-height: 38px; font-size: 12px;">
                    Review Requests
                </a>
            </div>
        </div>
    @endif

    <section class="dashboard-section" aria-labelledby="admin-system-heading">
        <div class="dashboard-section-heading">
            <h2 class="dashboard-section-title" id="admin-system-heading">System overview</h2>
            <p class="dashboard-section-description">Accounts, property inventory, and branch coverage.</p>
        </div>
        <div class="stats-grid" aria-label="System overview">
            <article class="card metric-card">
                <div class="metric-heading">
                    <span class="metric-label">Total Users</span>
                    <span class="metric-icon">
                        <span class="material-symbols-outlined">group</span>
                    </span>
                </div>
                <div class="metric-value">{{ $totalUsers }}</div>
                <div class="metric-trend">
                    <span class="status status-success">Registered accounts</span>
                </div>
                <div class="metric-footer">
                    <span>Includes all roles</span>
                    <strong>System wide</strong>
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
                    <span class="status status-neutral">
                        <span class="status-dot"></span>
                        Total registered
                    </span>
                </div>
                <div class="metric-footer">
                    <span>Across all branches</span>
                    <strong>{{ $totalBranches }} branches</strong>
                </div>
            </article>

            <article class="card metric-card">
                <div class="metric-heading">
                    <span class="metric-label">Internal Team</span>
                    <span class="metric-icon">
                        <span class="material-symbols-outlined">badge</span>
                    </span>
                </div>
                <div class="metric-value">{{ $totalStaff + $totalBranchManagers + $totalReceptionists }}</div>
                <div class="metric-trend">
                    <span class="status status-neutral">{{ $totalStaff }} staff · {{ $totalBranchManagers }} managers</span>
                </div>
                <div class="metric-footer">
                    <span>Receptionists</span>
                    <strong>{{ $totalReceptionists }}</strong>
                </div>
            </article>
        </div>
    </section>

    <section class="dashboard-section" aria-labelledby="admin-application-heading">
        <div class="dashboard-section-heading">
            <h2 class="dashboard-section-title" id="admin-application-heading">Applications &amp; property pipeline</h2>
            <p class="dashboard-section-description">Current application workload and property registrations awaiting review.</p>
        </div>
        <div class="stats-grid stats-grid-two" aria-label="Applications and property pipeline">
            <article class="card metric-card">
                <div class="metric-heading">
                    <span class="metric-label">Applications to Review</span>
                    <span class="metric-icon">
                        <span class="material-symbols-outlined">assignment</span>
                    </span>
                </div>
                <div class="metric-value">{{ $pendingApplications }}</div>
                <div class="metric-trend">
                    <span class="status status-neutral">{{ $totalApplications }} total applications</span>
                </div>
                <div class="metric-footer">
                    <span>Pending or under review</span>
                    <strong>{{ $pendingApplications }}</strong>
                </div>
            </article>

            <article class="card metric-card">
                <div class="metric-heading">
                    <span class="metric-label">Property Registrations</span>
                    <span class="metric-icon">
                        <span class="material-symbols-outlined">fact_check</span>
                    </span>
                </div>
                <div class="metric-value">{{ $pendingPropertyRegistrations }}</div>
                <div class="metric-trend">
                    <span class="status status-neutral">Pending review</span>
                </div>
                <div class="metric-footer">
                    <span>Awaiting approval</span>
                    <strong>{{ $pendingPropertyRegistrations }}</strong>
                </div>
            </article>
        </div>
    </section>

    <section class="dashboard-section" aria-labelledby="admin-lease-heading">
        <div class="dashboard-section-heading">
            <h2 class="dashboard-section-title" id="admin-lease-heading">Leases &amp; finance</h2>
            <p class="dashboard-section-description">Active tenancy, upcoming expirations, and payment verification.</p>
        </div>
        <div class="stats-grid stats-grid-two" aria-label="Leases and finance">
            <article class="card metric-card">
                <div class="metric-heading">
                    <span class="metric-label">Active Leases</span>
                    <span class="metric-icon">
                        <span class="material-symbols-outlined">history_edu</span>
                    </span>
                </div>
                <div class="metric-value">{{ $activeLeases }}</div>
                <div class="metric-trend">
                    <span class="status {{ $leasesExpiringSoon > 0 ? 'status-warning' : 'status-success' }}">
                        {{ $leasesExpiringSoon }} expiring in 30 days
                    </span>
                </div>
                <div class="metric-footer">
                    <span>Currently in effect</span>
                    <strong>{{ $activeLeases }}</strong>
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
                    <span class="status status-neutral">Submitted references</span>
                </div>
                <div class="metric-footer">
                    <span>Outstanding balance</span>
                    <strong>MVR {{ number_format($outstandingPayments, 0) }}</strong>
                </div>
            </article>

        </div>
    </section>

    <section class="dashboard-section" aria-labelledby="admin-operations-heading">
        <div class="dashboard-section-heading">
            <h2 class="dashboard-section-title" id="admin-operations-heading">Branch operations</h2>
            <p class="dashboard-section-description">Maintenance requests, support tickets, and scheduled viewings.</p>
        </div>
        <div class="stats-grid" aria-label="Branch operations">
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
                    <span class="metric-label">Open Support Tickets</span>
                    <span class="metric-icon">
                        <span class="material-symbols-outlined">support_agent</span>
                    </span>
                </div>
                <div class="metric-value">{{ $openSupportTickets }}</div>
                <div class="metric-trend">
                    <span class="status status-neutral">Across all branches</span>
                </div>
                <div class="metric-footer">
                    <span>Awaiting resolution</span>
                    <strong>{{ $openSupportTickets }}</strong>
                </div>
            </article>

            <article class="card metric-card">
                <div class="metric-heading">
                    <span class="metric-label">Upcoming Viewings</span>
                    <span class="metric-icon">
                        <span class="material-symbols-outlined">event</span>
                    </span>
                </div>
                <div class="metric-value">{{ $upcomingViewings }}</div>
                <div class="metric-trend">
                    <span class="status status-success">{{ $viewingsToday }} today</span>
                </div>
                <div class="metric-footer">
                    <span>Scheduled or confirmed</span>
                    <strong>{{ $upcomingViewings }}</strong>
                </div>
            </article>

        </div>
    </section>

    {{-- Client and owner summaries (Real Data) --}}
    <section class="dashboard-section" aria-labelledby="admin-directory-heading">
        <div class="dashboard-section-heading">
            <h2 class="dashboard-section-title" id="admin-directory-heading">People &amp; accounts</h2>
            <p class="dashboard-section-description">Registered clients and property owners across the system.</p>
        </div>
        <div class="registry-grid" aria-label="Client and owner registry">
            <article class="card registry-card">
                <div class="registry-heading">
                    <div>
                        <div class="metric-label">Clients</div>
                        <div class="registry-description">Registered tenants</div>
                    </div>
                    <span class="metric-icon">
                        <span class="material-symbols-outlined">person</span>
                    </span>
                </div>
                <div class="registry-value">{{ $totalClients }}</div>
                <div class="registry-footer">
                    <span>Client portal</span>
                    <strong>Active accounts</strong>
                </div>
            </article>

            <article class="card registry-card">
                <div class="registry-heading">
                    <div>
                        <div class="metric-label">Property Owners</div>
                        <div class="registry-description">Registered landlords</div>
                    </div>
                    <span class="metric-icon">
                        <span class="material-symbols-outlined">key</span>
                    </span>
                </div>
                <div class="registry-value">{{ $totalOwners }}</div>
                <div class="registry-footer">
                    <span>Branch coverage</span>
                    <strong>All branches</strong>
                </div>
            </article>
        </div>
    </section>

    @if (auth()->user()?->role === \App\Enums\UserRoles::ADMIN)
        <section class="card mb-4">
            <div class="card-heading d-flex justify-content-between align-items-center gap-3">
                <div>
                    <h2 class="card-title">Database Backup</h2>
                    <p class="card-subtitle">Download a backup of the Housing 4 Raajje database.</p>
                </div>
                <span class="material-symbols-outlined" aria-hidden="true">database</span>
            </div>

            @if (session('error'))
                <div class="alert alert-danger mt-3" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            <form action="{{ route('admin.database-backup.download') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-primary mt-3">
                    <span class="material-symbols-outlined" aria-hidden="true">download</span>
                    Download Database Backup
                </button>
            </form>
        </section>
    @endif

    {{-- Recent activity (Real Data) --}}
    <section class="card activity-card">
        <div class="card-heading activity-heading">
            <div>
                <h2 class="card-title">Recent Activity</h2>
                <p class="card-subtitle">Recent administrative and operational events</p>
            </div>
            <a href="{{ route('admin.audit-logs.index') }}" class="text-link">
                View all
                <span class="material-symbols-outlined">arrow_forward</span>
            </a>
        </div>

        <div class="activity-list">
            @forelse ($recentActivity as $activity)
                <article class="activity-item">
                    <div class="activity-icon activity-icon-{{ str_contains($activity->action, 'DELETE') ? 'warning' : (str_contains($activity->action, 'LOGIN') ? 'success' : 'neutral') }}">
                        <span class="material-symbols-outlined">
                            {{ str_contains($activity->action, 'USER') ? 'person_add' : (str_contains($activity->action, 'LOGIN') ? 'login' : 'info') }}
                        </span>
                    </div>

                    <div class="activity-details">
                        <div class="activity-title">
                            <strong>{{ str_replace('_', ' ', $activity->action) }}</strong>
                            <span class="activity-separator">·</span>
                            <span>{{ $activity->actor?->name ?? 'System' }}</span>
                        </div>
                        <p>{{ $activity->description }}</p>
                    </div>

                    <time class="activity-time">
                        {{ $activity->created_at->diffForHumans() }}
                    </time>
                </article>
            @empty
                <div style="padding: 2rem; text-align: center; color: var(--text-muted);">
                    No activity yet. Actions will appear here as they happen.
                </div>
            @endforelse
        </div>

        <div class="activity-footer">
            <span>Showing the latest 5 events</span>
            <span class="live-indicator">
                <span class="status-dot"></span>
                Live from Audit Log
            </span>
        </div>
    </section>

    <style>
        /* ... (Keep all your existing CSS from your pasted file here) ... */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 20px;
        }

        .dashboard-section {
            margin-bottom: 26px;
        }

        .dashboard-section-heading {
            margin-bottom: 14px;
        }

        .dashboard-section-title {
            margin: 0;
            color: var(--text-primary);
            font-size: 17px;
            font-weight: 800;
        }

        .dashboard-section-description {
            margin: 4px 0 0;
            color: var(--text-muted);
            font-size: 12px;
        }

        .dashboard-section .stats-grid,
        .dashboard-section .registry-grid {
            margin-bottom: 0;
        }

        .stats-grid-two {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .metric-card {
            display: flex;
            flex-direction: column;
            min-height: 205px;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .metric-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(71, 47, 36, 0.08);
        }

        .metric-heading,
        .registry-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .metric-label {
            color: var(--text-muted);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.10em;
            text-transform: uppercase;
        }

        .metric-icon {
            display: inline-grid;
            place-items: center;
            flex-shrink: 0;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--surface-soft);
            color: var(--primary-hover);
        }

        .metric-value,
        .registry-value {
            margin-top: 16px;
            color: var(--text-primary);
            font-family: 'Manrope', sans-serif;
            font-size: 36px;
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: -0.04em;
        }

        .metric-trend {
            margin-top: 10px;
        }

        .metric-footer,
        .registry-footer {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-top: auto;
            padding-top: 15px;
            color: var(--text-muted);
            font-size: 11px;
        }

        .metric-footer {
            margin-top: 18px;
            border-top: 1px solid var(--border);
        }

        .metric-footer strong,
        .registry-footer strong {
            color: var(--text-primary);
            text-align: right;
        }

        .registry-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }

        .registry-card {
            background: var(--surface);
        }

        .registry-description {
            margin-top: 4px;
            color: var(--text-muted);
            font-size: 12px;
        }

        .registry-value {
            margin-top: 12px;
        }

        .registry-footer {
            margin-top: 18px;
            border-top: 1px solid var(--border);
        }

        .text-warning {
            color: var(--warning) !important;
        }

        .activity-card {
            padding: 0;
            overflow: hidden;
        }

        .activity-heading {
            margin: 0;
            padding: 22px;
            border-bottom: 1px solid var(--border);
        }

        .text-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: var(--primary-hover);
            font-size: 12px;
            font-weight: 800;
            white-space: nowrap;
        }

        .text-link:hover {
            color: var(--primary);
        }

        .text-link .material-symbols-outlined {
            font-size: 17px;
        }

        .activity-item {
            display: grid;
            grid-template-columns: 40px minmax(0, 1fr) auto;
            align-items: center;
            gap: 14px;
            padding: 17px 16px;
            border-bottom: 1px solid var(--border);
        }

        .activity-item:hover {
            background: var(--surface-soft);
        }

        .activity-icon {
            display: grid;
            place-items: center;
            flex-shrink: 0;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--surface-soft);
            color: var(--primary-hover);
        }

        .activity-icon-success {
            background: var(--success-bg);
            color: var(--success);
        }

        .activity-icon-warning {
            background: var(--warning-bg);
            color: var(--warning);
        }

        .activity-icon-neutral {
            background: #eee5da;
            color: var(--text-muted);
        }

        .activity-details {
            min-width: 0;
        }

        .activity-title {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            gap: 5px 9px;
            overflow-wrap: anywhere;
        }

        .activity-title strong {
            color: var(--text-primary);
            font-size: 13px;
        }

        .activity-separator {
            color: var(--text-light);
        }

        .activity-details p {
            margin: 3px 0 0;
            color: var(--text-muted);
            font-size: 11px;
        }

        .activity-time {
            white-space: nowrap;
            align-self: center;
        }

        .activity-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 22px;
            background: var(--surface-soft);
            color: var(--text-muted);
            font-size: 10px;
        }

        .live-indicator {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-weight: 800;
        }

        .live-indicator .status-dot {
            background: var(--success);
        }

        @media (max-width: 1000px) {
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .stats-grid,
            .registry-grid {
                grid-template-columns: 1fr;
                gap: 14px;
            }

            .metric-card {
                min-height: 185px;
            }

            .activity-heading {
                align-items: flex-start;
                padding: 18px;
            }

            .activity-item {
                grid-template-columns: 34px minmax(0, 1fr);
                gap: 10px;
            }

            .activity-icon {
                width: 34px;
                height: 34px;
            }

            .activity-icon .material-symbols-outlined {
                font-size: 17px;
            }

            .activity-time {
                grid-column: 2;
                justify-self: start;
            }

            .activity-footer {
                align-items: flex-start;
                flex-direction: column;
                padding: 13px 16px;
            }

            .desktop-label {
                display: none;
            }
        }
    </style>

    @push('scripts')
        <script>
            document.getElementById('newEntryButton')?.addEventListener('click', () => {
                window.location.href = "{{ url('/admin/users/create') }}";
            });

            document.getElementById('exportReport')?.addEventListener('click', () => {
                window.alert('Report export has not been connected yet.');
            });
        </script>
    @endpush
@endsection