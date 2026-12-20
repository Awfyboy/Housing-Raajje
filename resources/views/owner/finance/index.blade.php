@extends('owner.layouts.master')

@section('title', 'Finance & Statements')
@section('activeNav', 'finance')

@push('styles')
<style>
    .finance-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }
    .finance-stat-card {
        background: var(--hr-surface, #fff);
        border: 1px solid var(--hr-border, #eee5da);
        border-radius: 1rem;
        padding: 16px 18px;
    }
    .finance-stat-label {
        font-size: 11px;
        color: #88796d;
        text-transform: uppercase;
        font-weight: 800;
        letter-spacing: 0.06em;
    }
    .finance-stat-value {
        font-size: 22px;
        font-weight: 800;
        margin-top: 4px;
        color: var(--hr-ink, #151e32);
    }

    /* Bar chart */
    .chart-bars-wrap {
        padding: 24px 12px 8px;
    }
    .chart-bars {
        display: flex;
        align-items: flex-end;
        justify-content: space-around;
        gap: 14px;
        height: 200px;
        border-bottom: 1px dashed #eee5da;
        padding-bottom: 8px;
    }
    .chart-bar-col {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-end;
        height: 100%;
        max-width: 80px;
    }
    .chart-bar-val {
        font-size: 11px;
        font-weight: 700;
        color: #5b3d2e;
        margin-bottom: 6px;
        white-space: nowrap;
    }
    .chart-bar {
        width: 100%;
        max-width: 44px;
        border-radius: 6px 6px 0 0;
        min-height: 6px;
        transition: height 0.3s ease;
    }
    .chart-bar-labels {
        display: flex;
        justify-content: space-around;
        gap: 14px;
        padding-top: 8px;
    }
    .chart-bar-label {
        flex: 1;
        text-align: center;
        font-size: 11px;
        font-weight: 600;
        color: #786f67;
        max-width: 80px;
    }

    .period-btn-group {
        display: inline-flex;
        background: #f1ece6;
        border-radius: 8px;
        padding: 3px;
        gap: 2px;
    }
    .period-btn {
        padding: 6px 12px;
        font-size: 12px;
        font-weight: 700;
        border-radius: 6px;
        text-decoration: none;
        color: #5b3d2e;
    }
    .period-btn.active {
        background: #432d24;
        color: #fff;
    }

    @media (max-width: 992px) {
        .finance-stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 576px) {
        .finance-stats-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
<div class="page-container page-content">

    <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
        <div>
            <p class="eyebrow mb-1">Portfolio Finance</p>
            <h1 class="section-heading mb-1">Rental Income &amp; Statements</h1>
            <p class="text-muted-custom mb-0">Track rental collections, payouts, and download financial statements.</p>
        </div>

        <a href="{{ route('owner.finance.export', ['period' => $period]) }}" class="btn-hr">
            <span class="material-symbols-outlined">download</span>
            Download Statement (CSV)
        </a>
    </div>

    {{-- Summary cards --}}
    <div class="finance-stats-grid">
        <div class="finance-stat-card">
            <div class="finance-stat-label">Total Collected (YTD)</div>
            <div class="finance-stat-value" style="color:#33825a;">MVR {{ number_format($totalCollectedYtd, 2) }}</div>
        </div>
        <div class="finance-stat-card">
            <div class="finance-stat-label">Est. Net Payout (After {{ 10 }}% Fee)</div>
            <div class="finance-stat-value">MVR {{ number_format($netPayout, 2) }}</div>
        </div>
        <div class="finance-stat-card">
            <div class="finance-stat-label">Pending Collections</div>
            <div class="finance-stat-value" style="color:#b45309;">MVR {{ number_format($totalPending, 2) }}</div>
        </div>
        <div class="finance-stat-card">
            <div class="finance-stat-label">Overdue</div>
            <div class="finance-stat-value" style="color:#ba1a1a;">MVR {{ number_format($totalOverdue, 2) }}</div>
        </div>
    </div>

    {{-- Rental Income Bar Chart Card --}}
    <div class="hr-card mb-4">
        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-3">
            <div>
                <h2 class="hr-card-title mb-1">Rental Income</h2>
                <p class="small text-muted-custom mb-0">Historical collection across regular tenancies</p>
            </div>

            <div class="period-btn-group" role="group" aria-label="Income chart period">
                <a href="{{ route('owner.finance.index', ['period' => '6m']) }}"
                   class="period-btn {{ $period === '6m' ? 'active' : '' }}">Last 6 Months</a>
                <a href="{{ route('owner.finance.index', ['period' => 'ytd']) }}"
                   class="period-btn {{ $period === 'ytd' ? 'active' : '' }}">YTD</a>
                <a href="{{ route('owner.finance.index', ['period' => '1y']) }}"
                   class="period-btn {{ $period === '1y' ? 'active' : '' }}">1 Year</a>
            </div>
        </div>

        {{-- Pure CSS Bar Chart --}}
        <div class="chart-bars-wrap">
            <div class="chart-bars">
                @foreach($chartData as $index => $bar)
                    @php
                        $pct = $chartMax > 0 ? min(100, round(($bar['amount'] / $chartMax) * 100)) : 0;
                        $pct = max($pct, 3); // minimum visual stub if 0
                        // Color palette progression like mockup (light beige → dark brown)
                        $palette = ['#eee5da', '#eee5da', '#e3cdb8', '#e3cdb8', '#6b4937', '#432d24', '#8a6248', '#5b3d2e', '#432d24', '#6b4937', '#8a6248', '#432d24'];
                        $barColor = $palette[$index % count($palette)];
                    @endphp
                    <div class="chart-bar-col">
                        <div class="chart-bar-val">
                            @if($bar['amount'] >= 1000)
                                {{ round($bar['amount'] / 1000) }}k
                            @else
                                {{ number_format($bar['amount'], 0) }}
                            @endif
                        </div>
                        <div class="chart-bar" style="height: {{ $pct }}%; background: {{ $barColor }};"></div>
                    </div>
                @endforeach
            </div>

            <div class="chart-bar-labels">
                @foreach($chartData as $bar)
                    <div class="chart-bar-label">{{ $bar['label'] }}</div>
                @endforeach
            </div>
        </div>

        {{-- Soft panel footer --}}
        <div class="soft-panel p-3 mt-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2"
             style="background:#f6f1ea; border-radius:0.75rem;">
            <div class="small text-muted-custom">
                <span class="material-symbols-outlined align-middle text-success me-1" style="font-size:18px;">verified</span>
                Total collected ({{ strtoupper($period) }}):
                <strong class="text-dark">MVR {{ number_format($totalCollectedPeriod, 2) }}</strong>
            </div>
            <span class="small fw-bold text-success">{{ $onTimeRate }}% on-time payment rate</span>
        </div>
    </div>

    {{-- Leased Properties / Payment Breakdown by Lease --}}
    <div class="hr-card mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="hr-card-title mb-0">Leased Properties &amp; Payment Records</h2>
                <p class="small text-muted-custom mb-0">Click a property to view its full payment schedule.</p>
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                <thead>
                    <tr style="border-bottom: 1px solid #dfe6ef;">
                        <th style="padding: 0.6rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Lease / Property</th>
                        <th style="padding: 0.6rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Tenant</th>
                        <th style="padding: 0.6rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Monthly Rent</th>
                        <th style="padding: 0.6rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Paid</th>
                        <th style="padding: 0.6rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Pending</th>
                        <th style="padding: 0.6rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Status</th>
                        <th style="padding: 0.6rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leases as $lease)
                        @php
                            $leasePaid = (float) $lease->payments->where('status', 'paid')->sum('amount');
                            $leasePending = (float) $lease->payments->whereIn('status', ['pending', 'overdue'])->sum('amount');
                        @endphp
                        <tr style="border-bottom: 1px solid #f1f4f8;">
                            <td style="padding: 0.65rem 0.75rem;">
                                <div class="fw-bold" style="color:#151e32;">{{ $lease->property->title ?? 'Deleted Property' }}</div>
                                <div style="font-size:11px; color:#71829e;">{{ $lease->lease_number }} · {{ $lease->property->location ?? '' }}</div>
                            </td>
                            <td style="padding: 0.65rem 0.75rem; color:#4a5568;">
                                {{ $lease->client->user->name ?? 'Unknown' }}
                            </td>
                            <td style="padding: 0.65rem 0.75rem; font-weight:700;">
                                MVR {{ number_format((float) $lease->monthly_rent, 2) }}
                            </td>
                            <td style="padding: 0.65rem 0.75rem; color:#33825a; font-weight:700;">
                                MVR {{ number_format($leasePaid, 2) }}
                            </td>
                            <td style="padding: 0.65rem 0.75rem; color:#b45309; font-weight:700;">
                                MVR {{ number_format($leasePending, 2) }}
                            </td>
                            <td style="padding: 0.65rem 0.75rem;">
                                @php
                                    $stStyle = match($lease->status) {
                                        'active' => 'background:#e5f5ec; color:#33825a;',
                                        'pending_signature' => 'background:#fff6df; color:#b45309;',
                                        'terminated' => 'background:#ffdad6; color:#ba1a1a;',
                                        default => 'background:#f1f4f8; color:#71829e;',
                                    };
                                @endphp
                                <span style="font-size:10px; padding:0.2rem 0.5rem; border-radius:4px; font-weight:700; text-transform:uppercase; {{ $stStyle }}">
                                    {{ str_replace('_', ' ', $lease->status) }}
                                </span>
                            </td>
                            <td style="padding: 0.65rem 0.75rem;">
                                <a href="{{ route('owner.leases.show', $lease) }}" class="text-link-hr" style="font-size:12px;">
                                    Details <span class="material-symbols-outlined" style="font-size:16px;">arrow_forward</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding: 2rem; text-align: center; color: #a0aec0;">
                                No leases recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Recent Payment Transactions --}}
    <div class="hr-card">
        <div class="mb-3">
            <h2 class="hr-card-title mb-0">Recent Payment Records</h2>
            <p class="small text-muted-custom mb-0">Latest rent, deposit, and advance entries across your properties.</p>
        </div>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                <thead>
                    <tr style="border-bottom: 1px solid #dfe6ef;">
                        <th style="padding: 0.6rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Lease / Property</th>
                        <th style="padding: 0.6rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Type</th>
                        <th style="padding: 0.6rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Amount</th>
                        <th style="padding: 0.6rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Due Date</th>
                        <th style="padding: 0.6rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Paid At</th>
                        <th style="padding: 0.6rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentPayments as $payment)
                        @php
                            $stStyle = match($payment->status) {
                                'paid' => 'background:#e5f5ec; color:#33825a;',
                                'overdue' => 'background:#ffdad6; color:#ba1a1a;',
                                default => 'background:#fff6df; color:#b45309;',
                            };
                        @endphp
                        <tr style="border-bottom: 1px solid #f1f4f8;">
                            <td style="padding: 0.65rem 0.75rem;">
                                <div class="fw-bold">{{ $payment->lease->property->title ?? '—' }}</div>
                                <div style="font-size:11px; color:#71829e;">{{ $payment->lease->lease_number ?? '' }}</div>
                            </td>
                            <td style="padding: 0.65rem 0.75rem; text-transform:capitalize; font-weight:600;">{{ $payment->payment_type }}</td>
                            <td style="padding: 0.65rem 0.75rem; font-weight:700;">MVR {{ number_format((float) $payment->amount, 2) }}</td>
                            <td style="padding: 0.65rem 0.75rem; font-size:12px; color:#71829e;">{{ optional($payment->due_date)->format('d M Y') ?? '—' }}</td>
                            <td style="padding: 0.65rem 0.75rem; font-size:12px;">{{ optional($payment->paid_at)->format('d M Y') ?? '—' }}</td>
                            <td style="padding: 0.65rem 0.75rem;">
                                <span style="font-size:10px; padding:0.2rem 0.5rem; border-radius:4px; font-weight:700; text-transform:uppercase; {{ $stStyle }}">
                                    {{ $payment->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding: 2rem; text-align: center; color: #a0aec0;">No payment records yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection