<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Entity\Lease;
use App\Models\Entity\Owner;
use App\Models\Entity\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    // Platform management fee percentage (used for net payout estimate)
    private const MANAGEMENT_FEE_PERCENT = 10;

    private function currentOwner(): Owner
    {
        $owner = Auth::user()->ownerProfile
            ?? Auth::user()->owner
            ?? Owner::where('user_id', Auth::id())->first();

        abort_unless($owner, 403, 'Owner profile not found.');
        return $owner;
    }

    // Finance dashboard: chart, totals, leased properties, recent payment records
    public function index(Request $request)
    {
        $owner = $this->currentOwner();
        $period = $request->query('period', '6m'); // 6m | ytd | 1y

        // Base query: payments belonging to this owner's leases/properties
        $basePayments = Payment::query()
            ->whereHas('lease', fn ($q) => $q->where('owner_id', $owner->id));

        // Period range for chart + totals
        [$startDate, $endDate] = $this->resolvePeriodRange($period);

        // Monthly buckets for the bar chart
        $chartMonths = $this->buildMonthlyBuckets($startDate, $endDate);

        // Paid payments in range grouped by Y-m
        $paidInRange = (clone $basePayments)
            ->where('status', Payment::STATUS_PAID)
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('paid_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
                  ->orWhere(function ($q2) use ($startDate, $endDate) {
                      $q2->whereNull('paid_at')
                         ->whereBetween('due_date', [$startDate->toDateString(), $endDate->toDateString()]);
                  });
            })
            ->get();

        $collectedByMonth = $paidInRange
            ->groupBy(function ($p) {
                $date = $p->paid_at ?? $p->due_date;
                return $date ? Carbon::parse($date)->format('Y-m') : 'unknown';
            })
            ->map(fn ($rows) => (float) $rows->sum('amount'));

        // Build bar series
        $maxBucket = 0;
        $chartData = [];
        foreach ($chartMonths as $ym => $label) {
            $amount = $collectedByMonth[$ym] ?? 0;
            $maxBucket = max($maxBucket, $amount);
            $chartData[] = [
                'ym'     => $ym,
                'label'  => $label,
                'amount' => $amount,
            ];
        }

        // Round chart max to a clean ceiling (at least 50000 or next 10k above max)
        $chartMax = $maxBucket > 0
            ? (int) (ceil($maxBucket / 10000) * 10000)
            : 50000;
        $chartMax = max($chartMax, 10000);

        // YTD / period totals
        $totalCollectedPeriod = (float) $paidInRange->sum('amount');
        $totalCollectedYtd = (float) (clone $basePayments)
            ->where('status', Payment::STATUS_PAID)
            ->where(function ($q) {
                $q->whereYear('paid_at', now()->year)
                  ->orWhere(function ($q2) {
                      $q2->whereNull('paid_at')->whereYear('due_date', now()->year);
                  });
            })
            ->sum('amount');

        $totalPending = (float) (clone $basePayments)
            ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_OVERDUE])
            ->sum('amount');

        $totalOverdue = (float) (clone $basePayments)
            ->where('status', Payment::STATUS_OVERDUE)
            ->sum('amount');

        // On-time payment rate (for all paid payments of owner)
        $allPaid = (clone $basePayments)->where('status', Payment::STATUS_PAID)->get();
        $onTimeCount = $allPaid->filter(function ($p) {
            if (!$p->due_date || !$p->paid_at) return true;
            return $p->paid_at->startOfDay()->lte($p->due_date->startOfDay());
        })->count();
        $onTimeRate = $allPaid->count() > 0
            ? (int) round(($onTimeCount / $allPaid->count()) * 100)
            : 100;

        // Management fee & net payout estimate
        $managementFee = $totalCollectedYtd * (self::MANAGEMENT_FEE_PERCENT / 100);
        $netPayout = $totalCollectedYtd - $managementFee;

        // Leases belonging to this owner (with payment summaries)
        $leases = Lease::with(['property', 'client.user', 'payments'])
            ->where('owner_id', $owner->id)
            ->latest()
            ->get();

        // Recent payment records (last 10)
        $recentPayments = (clone $basePayments)
            ->with(['lease.property', 'lease.client.user'])
            ->orderByDesc('due_date')
            ->latest('id')
            ->take(10)
            ->get();

        return view('owner.finance.index', compact(
            'owner',
            'period',
            'chartData',
            'chartMax',
            'totalCollectedPeriod',
            'totalCollectedYtd',
            'totalPending',
            'totalOverdue',
            'onTimeRate',
            'managementFee',
            'netPayout',
            'leases',
            'recentPayments'
        ));
    }

    // Show detailed payment ledger for one leased property
    public function show(Lease $lease)
    {
        $owner = $this->currentOwner();

        abort_unless($lease->owner_id === $owner->id, 403, 'Unauthorized lease access.');

        $lease->load([
            'property.branch',
            'client.user',
            'payments' => fn ($q) => $q->orderBy('due_date'),
        ]);

        $paidTotal = (float) $lease->payments->where('status', Payment::STATUS_PAID)->sum('amount');
        $pendingTotal = (float) $lease->payments->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_OVERDUE])->sum('amount');

        return view('owner.finance.show', compact('lease', 'paidTotal', 'pendingTotal'));
    }

    // Downloadable financial statement (CSV) for the selected period
    public function export(Request $request): StreamedResponse
    {
        $owner = $this->currentOwner();
        $period = $request->query('period', 'ytd');
        [$startDate, $endDate] = $this->resolvePeriodRange($period);

        $payments = Payment::query()
            ->with(['lease.property', 'lease.client.user'])
            ->whereHas('lease', fn ($q) => $q->where('owner_id', $owner->id))
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('due_date', [$startDate->toDateString(), $endDate->toDateString()])
                  ->orWhereBetween('paid_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()]);
            })
            ->orderBy('due_date')
            ->get();

        $filename = 'owner-financial-statement-' . $period . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($payments, $owner) {
            $handle = fopen('php://output', 'w');

            // Header metadata
            fputcsv($handle, ['Owner Financial Statement']);
            fputcsv($handle, ['Owner', $owner->user->name ?? '—', $owner->user->email ?? '']);
            fputcsv($handle, ['Generated At', now()->format('d M Y, H:i')]);
            fputcsv($handle, []);

            // Column headers
            fputcsv($handle, [
                'Lease #',
                'Property',
                'Client',
                'Payment Type',
                'Amount (MVR)',
                'Due Date',
                'Paid At',
                'Method',
                'Status',
                'Reference',
            ]);

            foreach ($payments as $p) {
                fputcsv($handle, [
                    $p->lease->lease_number ?? '',
                    $p->lease->property->title ?? '',
                    $p->lease->client->user->name ?? '',
                    $p->payment_type,
                    number_format((float) $p->amount, 2, '.', ''),
                    optional($p->due_date)->format('Y-m-d') ?? '',
                    optional($p->paid_at)->format('Y-m-d H:i') ?? '',
                    $p->payment_method ?? '',
                    $p->status,
                    $p->transaction_reference ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Resolve start and end dates for 6m / ytd / 1y periods.
     */
    private function resolvePeriodRange(string $period): array
    {
        $end = now()->copy()->endOfDay();

        return match ($period) {
            'ytd'   => [now()->copy()->startOfYear(), $end],
            '1y'    => [now()->copy()->subMonths(11)->startOfMonth(), $end],
            default => [now()->copy()->subMonths(5)->startOfMonth(), $end],
        };
    }

    /**
     * Build month buckets [ 'Y-m' => 'M' ] for the chart.
     */
    private function buildMonthlyBuckets(Carbon $start, Carbon $end): array
    {
        $months = [];
        $cursor = $start->copy()->startOfMonth();
        $last = $end->copy()->startOfMonth();

        while ($cursor->lte($last)) {
            $months[$cursor->format('Y-m')] = $cursor->format('M');
            $cursor->addMonth();
        }

        return $months;
    }
}