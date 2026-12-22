@extends('branch-manager.layouts.master')

@section('title', 'Branch Reports')

@section('content')
<style>
    .report-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; margin-bottom: 20px; }
    .report-metric { padding: 16px 18px; border: 1px solid #e6ecf3; border-radius: 12px; background: #fff; }
    .report-label { color: #71829e; font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
    .report-value { margin-top: 6px; color: #151e32; font-size: 25px; font-weight: 800; }
    .report-note { margin-top: 4px; color: #71829e; font-size: 11px; }
    .report-columns { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 18px; margin-bottom: 20px; }
    .report-panel { padding: 20px; }
    .report-panel h2 { margin: 0 0 16px; color: #151e32; font-size: 16px; }
    .report-row { margin-bottom: 14px; }
    .report-row:last-child { margin-bottom: 0; }
    .report-row-head { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 5px; color: #4a5568; font-size: 12px; }
    .report-track { height: 8px; overflow: hidden; border-radius: 99px; background: #edf1f6; }
    .report-fill { height: 100%; border-radius: inherit; background: #315d8a; }
    .report-table { width: 100%; border-collapse: collapse; font-size: 12px; }
    .report-table th { padding: .6rem .65rem; border-bottom: 1px solid #dfe6ef; color: #71829e; font-size: 10px; text-align: left; text-transform: uppercase; }
    .report-table td { padding: .65rem; border-bottom: 1px solid #f1f4f8; color: #4a5568; vertical-align: top; }
    @media (max-width: 640px) { .report-columns { grid-template-columns: 1fr; } }
</style>

<div class="page-heading">
    <div class="eyebrow">Operations Oversight</div>
    <h1 class="page-title">Branch Reports</h1>
    <p class="page-description">Live occupancy, lease, payment, maintenance, and viewing performance for your branch.</p>
</div>

<section class="report-grid" aria-label="Branch performance overview">
    <article class="report-metric">
        <div class="report-label">Property Occupancy</div>
        <div class="report-value">{{ $report['properties']['occupancy_rate'] }}%</div>
        <div class="report-note">{{ $report['properties']['rented'] }} rented of {{ $report['properties']['total'] }} properties</div>
    </article>
    <article class="report-metric">
        <div class="report-label">Active Leases</div>
        <div class="report-value">{{ number_format($report['leases']['active']) }}</div>
        <div class="report-note">{{ $report['leases']['expiring'] }} expire within 30 days</div>
    </article>
    <article class="report-metric">
        <div class="report-label">Payments Collected This Month</div>
        <div class="report-value" style="font-size: 21px;">MVR {{ number_format($report['payments']['collected'], 2) }}</div>
        <div class="report-note">Rent received: MVR {{ number_format($report['payments']['rent_collected'], 2) }}</div>
        <div class="report-note">
            @if ($report['payments']['due_collection_rate'] === null)
                No payments were due so far this month.
            @else
                {{ $report['payments']['due_collection_rate'] }}% collected (MVR {{ number_format($report['payments']['paid_due_this_month'], 2) }} of MVR {{ number_format($report['payments']['due_this_month'], 2) }} due through today).
            @endif
        </div>
    </article>
    <article class="report-metric">
        <div class="report-label">Open Maintenance</div>
        <div class="report-value">{{ number_format($report['maintenance']['open']) }}</div>
        <div class="report-note">{{ $report['maintenance']['urgent'] }} urgent requests</div>
    </article>
</section>

<div class="report-columns">
    <section class="card report-panel">
        <h2>Rent Collections · Last 6 Months</h2>
        @if ($monthlyCollections->sum('amount') > 0)
            @foreach ($monthlyCollections as $month)
                <div class="report-row">
                    <div class="report-row-head">
                        <span>{{ $month['label'] }}</span>
                        <strong>MVR {{ number_format($month['amount'], 2) }}</strong>
                    </div>
                    <div class="report-track">
                        <div class="report-fill" style="width: {{ min(100, round($month['amount'] / $monthlyCollectionMax * 100)) }}%;"></div>
                    </div>
                </div>
            @endforeach
        @else
            <p class="report-note">No rent payments were collected in the last six months.</p>
        @endif
        <div class="report-note" style="margin-top: 14px;">Year-to-date rent collections: <strong>MVR {{ number_format($report['payments']['collected_rent_ytd'], 2) }}</strong></div>
    </section>

    <section class="card report-panel">
        <h2>Payments by Type · Year to Date</h2>
        @if ($paymentTypeTotals->isEmpty())
            <p class="report-note">No paid transactions have been recorded this year.</p>
        @else
            @php($paymentTypeMax = max(1, (float) $paymentTypeTotals->max()))
            @foreach ($paymentTypeTotals as $type => $amount)
                <div class="report-row">
                    <div class="report-row-head">
                        <span>{{ str_replace('_', ' ', ucfirst($type)) }}</span>
                        <strong>MVR {{ number_format($amount, 2) }}</strong>
                    </div>
                    <div class="report-track">
                        <div class="report-fill" style="width: {{ min(100, round($amount / $paymentTypeMax * 100)) }}%; background: #43856a;"></div>
                    </div>
                </div>
            @endforeach
        @endif
        <div class="report-note" style="margin-top: 14px;">
            Outstanding MVR {{ number_format($report['payments']['outstanding'], 2) }}
            · Overdue MVR {{ number_format($report['payments']['overdue'], 2) }}
        </div>
    </section>
</div>

<div class="report-columns">
    <section class="card report-panel">
        <h2>Portfolio &amp; Lease Activity</h2>
        <div class="report-row-head"><span>Pending review</span><strong>{{ $report['properties']['pending'] }}</strong></div>
        <div class="report-row-head"><span>Available properties</span><strong>{{ $report['properties']['available'] }}</strong></div>
        <div class="report-row-head"><span>Properties with active leases</span><strong>{{ $report['properties']['rented'] }}</strong></div>
        <div class="report-row-head"><span>Unavailable properties</span><strong>{{ $report['properties']['unavailable'] }}</strong></div>
        <div class="report-row-head"><span>Leases pending signature</span><strong>{{ $report['leases']['pending'] }}</strong></div>
        <div class="report-row-head"><span>Leases created this month</span><strong>{{ $report['leases']['created_this_month'] }}</strong></div>
        <div class="report-row-head"><span>Active monthly rent</span><strong>MVR {{ number_format($report['leases']['monthly_rent'], 2) }}</strong></div>
    </section>

    <section class="card report-panel">
        <h2>Application Turnaround</h2>
        <div class="report-row-head"><span>Total applications</span><strong>{{ $report['applications']['total'] }}</strong></div>
        <div class="report-row-head"><span>Pending review</span><strong>{{ $report['applications']['pending'] }}</strong></div>
        <div class="report-row-head"><span>Approved this month</span><strong>{{ $report['applications']['approved_this_month'] }}</strong></div>
        <div class="report-row-head"><span>Rejected</span><strong>{{ $report['applications']['rejected'] }}</strong></div>
        <div class="report-row-head">
            <span>Average submission-to-decision time</span>
            <strong>{{ $report['applications']['average_decision_days'] !== null ? number_format($report['applications']['average_decision_days'], 1).' days' : '—' }}</strong>
        </div>
    </section>

    <section class="card report-panel">
        <h2>Maintenance Performance</h2>
        <div class="report-row-head"><span>Total requests</span><strong>{{ $report['maintenance']['total'] }}</strong></div>
        <div class="report-row-head"><span>Resolved this month</span><strong>{{ $report['maintenance']['resolved_this_month'] }}</strong></div>
        <div class="report-row-head"><span>Open / in progress</span><strong>{{ $report['maintenance']['open'] }}</strong></div>
        <div class="report-row-head"><span>Urgent open requests</span><strong>{{ $report['maintenance']['urgent'] }}</strong></div>
        <div class="report-row-head">
            <span>Average resolution time (year to date)</span>
            <strong>{{ $report['maintenance']['average_resolution_hours'] !== null ? number_format($report['maintenance']['average_resolution_hours'], 1).' hrs' : '—' }}</strong>
        </div>
        <div class="report-note">Resolution time is measured from request report to resolution.</div>
    </section>
</div>

<div class="report-columns">
    <section class="card report-panel">
        <h2>Staff Viewing Performance</h2>
        @if ($staffPerformance->isEmpty())
            <p class="report-note">No completed staff-assigned viewings have been recorded.</p>
        @else
            <div style="overflow-x: auto;">
                <table class="report-table">
                    <thead><tr><th>Staff Member</th><th>Completed Viewings</th><th>Feedback</th><th>Average Rating</th></tr></thead>
                    <tbody>
                        @foreach ($staffPerformance as $staff)
                            <tr>
                                <td>{{ $staff['name'] }}</td>
                                <td>{{ $staff['completed_viewings'] }}</td>
                                <td>{{ $staff['feedback_count'] }}</td>
                                <td>{{ $staff['average_rating'] !== null ? number_format($staff['average_rating'], 1).'/5' : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card report-panel">
        <h2>Viewing Funnel &amp; Feedback</h2>
        <div class="report-row-head"><span>Total viewings</span><strong>{{ $report['viewings']['total'] }}</strong></div>
        <div class="report-row-head"><span>Upcoming viewings</span><strong>{{ $report['viewings']['upcoming'] }}</strong></div>
        <div class="report-row-head"><span>Completed viewings this month</span><strong>{{ $report['viewings']['completed_this_month'] }}</strong></div>
        <div class="report-row-head"><span>Feedback records</span><strong>{{ $report['viewings']['feedback_count'] }}</strong></div>
        <div class="report-row-head"><span>Client interested</span><strong>{{ $report['viewings']['interested_rate'] }}%</strong></div>
        <h3 style="margin: 18px 0 12px; color: #151e32; font-size: 13px;">Recorded reasons for not selecting</h3>
        @php($recordedReasons = $viewingReasonStats->where('count', '>', 0))
        @forelse ($recordedReasons as $reason)
            <div class="report-row">
                <div class="report-row-head"><span>{{ $reason['label'] }}</span><strong>{{ $reason['count'] }} · {{ $reason['percentage'] }}%</strong></div>
                <div class="report-track"><div class="report-fill" style="width: {{ min(100, $reason['percentage']) }}%; background: #b97542;"></div></div>
            </div>
        @empty
            <p class="report-note">No categorized rejection feedback has been recorded.</p>
        @endforelse
    </section>

    <section class="card report-panel">
        <h2>Priority Maintenance Queue</h2>
        @if ($urgentMaintenance->isEmpty())
            <p class="report-note">There are no open maintenance requests.</p>
        @else
            <div style="overflow-x: auto;">
                <table class="report-table">
                    <thead><tr><th>Property / Issue</th><th>Priority</th><th>Reported</th></tr></thead>
                    <tbody>
                        @foreach ($urgentMaintenance as $request)
                            <tr>
                                <td><strong>{{ $request->property?->title ?? 'Property unavailable' }}</strong><div>{{ $request->title }}</div></td>
                                <td>{{ ucfirst($request->priority) }} · {{ str_replace('_', ' ', ucfirst($request->status)) }}</td>
                                <td>{{ $request->reported_at?->format('d M Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>

<div class="report-columns">
    <section class="card report-panel">
        <h2>Recent Payments</h2>
        @if ($recentPayments->isEmpty())
            <p class="report-note">No payments have been recorded.</p>
        @else
            <div style="overflow-x: auto;">
                <table class="report-table">
                    <thead><tr><th>Lease / Tenant</th><th>Amount</th><th>Type</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($recentPayments as $payment)
                            <tr>
                                <td><strong>{{ $payment->lease?->lease_number ?: '#'.($payment->lease_id ?? $payment->id) }}</strong><div>{{ $payment->lease?->client?->user?->name ?? '—' }}</div></td>
                                <td>MVR {{ number_format((float) $payment->amount, 2) }}</td>
                                <td>{{ str_replace('_', ' ', ucfirst($payment->payment_type)) }}</td>
                                <td>{{ ucfirst($payment->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card report-panel">
        <h2>Recent Lease Activity</h2>
        @if ($recentLeases->isEmpty())
            <p class="report-note">No leases have been created.</p>
        @else
            <div style="overflow-x: auto;">
                <table class="report-table">
                    <thead><tr><th>Lease / Property</th><th>Tenant</th><th>Term</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($recentLeases as $lease)
                            <tr>
                                <td><strong>{{ $lease->lease_number ?: '#'.$lease->id }}</strong><div>{{ $lease->property?->title ?? '—' }}</div></td>
                                <td>{{ $lease->client?->user?->name ?? '—' }}</td>
                                <td>{{ $lease->start_date?->format('d M Y') ?? '—' }}<div>to {{ $lease->end_date?->format('d M Y') ?? '—' }}</div></td>
                                <td>{{ str_replace('_', ' ', ucfirst($lease->status)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>

<section class="card report-panel" style="margin-bottom: 20px;">
    <h2>Completed Viewing Timeline</h2>
    @if ($recentViewings->isEmpty())
        <p class="report-note">No completed viewings have been recorded.</p>
    @else
        <div style="overflow-x: auto;">
            <table class="report-table">
                <thead><tr><th>Date</th><th>Property</th><th>Rating</th><th>Interest</th><th>Staff Notes</th></tr></thead>
                <tbody>
                    @foreach ($recentViewings as $viewing)
                        <tr>
                            <td>{{ ($viewing->completed_at ?? $viewing->scheduled_at)?->format('d M Y') ?? '—' }}</td>
                            <td>{{ $viewing->application?->property?->title ?? '—' }}</td>
                            <td>{{ $viewing->feedback?->rating ? $viewing->feedback->rating.'/5' : '—' }}</td>
                            <td>{{ $viewing->feedback ? ($viewing->feedback->interested ? 'Interested' : 'Not interested') : 'No feedback' }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($viewing->feedback?->comments ?? '', 160) ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
