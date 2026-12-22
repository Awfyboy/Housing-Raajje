<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Entity\Lease;
use App\Models\Entity\MaintenanceRequest;
use App\Models\Entity\Payment;
use App\Models\Entity\Property;
use App\Models\Entity\Viewing;
use App\Models\Entity\ViewingFeedback;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $owner = Auth::user()->ownerProfile;

        if (! $owner) {
            return redirect()->route('profile.edit')
                ->with('status', 'Please complete your Owner profile first.');
        }

        $propertyQuery = Property::query()->where('owner_id', $owner->id);
        $totalProperties = (clone $propertyQuery)->count();
        $activeRentals = (clone $propertyQuery)->where('status', Property::STATUS_RENTED)->count();
        $availableUnits = (clone $propertyQuery)->where('status', Property::STATUS_AVAILABLE)->count();
        $maintenanceUnits = (clone $propertyQuery)->where('status', Property::STATUS_UNAVAILABLE)->count();
        $pendingUnits = (clone $propertyQuery)->where('status', Property::STATUS_PENDING)->count();
        $occupancyRate = $totalProperties > 0
            ? round(($activeRentals / $totalProperties) * 100)
            : 0;

        $properties = (clone $propertyQuery)
            ->with('branch')
            ->latest()
            ->limit(3)
            ->get();
        $propertyLocations = (clone $propertyQuery)
            ->whereNotNull('location')
            ->distinct()
            ->orderBy('location')
            ->pluck('location')
            ->implode(' & ');

        $propertyStatusBreakdown = collect([
            ['label' => 'Rented', 'count' => $activeRentals, 'color' => 'var(--hr-primary)'],
            ['label' => 'Available', 'count' => $availableUnits, 'color' => 'var(--hr-success-dot)'],
            ['label' => 'Maintenance', 'count' => $maintenanceUnits, 'color' => 'var(--hr-text-light)'],
            ['label' => 'Pending review', 'count' => $pendingUnits, 'color' => '#d8b7a5'],
        ])->map(function (array $status) use ($totalProperties): array {
            $status['percentage'] = $totalProperties > 0
                ? round(($status['count'] / $totalProperties) * 100, 1)
                : 0;

            return $status;
        });

        $ownerPayments = Payment::query()
            ->whereHas('lease', fn ($query) => $query->where('owner_id', $owner->id));
        $chartStart = now()->copy()->startOfMonth()->subMonths(5);
        $chartEnd = now()->copy();
        $paidRentPayments = (clone $ownerPayments)
            ->where('payment_type', 'rent')
            ->where('status', Payment::STATUS_PAID)
            ->where(function ($query) use ($chartStart, $chartEnd): void {
                $query->whereBetween('paid_at', [$chartStart, $chartEnd])
                    ->orWhere(function ($fallbackQuery) use ($chartStart, $chartEnd): void {
                        $fallbackQuery->whereNull('paid_at')
                            ->whereBetween('due_date', [$chartStart->toDateString(), $chartEnd->toDateString()]);
                    });
            })
            ->get(['amount', 'paid_at', 'due_date']);

        $incomeByMonth = $paidRentPayments
            ->groupBy(fn (Payment $payment): string => ($payment->paid_at ?? $payment->due_date)->format('Y-m'))
            ->map(fn ($payments): float => (float) $payments->sum('amount'));

        $monthlyIncomeData = collect(range(0, 5))
            ->map(function (int $offset) use ($chartStart, $incomeByMonth): array {
                $month = $chartStart->copy()->addMonths($offset);

                return [
                    'key' => $month->format('Y-m'),
                    'label' => $month->format('M'),
                    'amount' => (float) $incomeByMonth->get($month->format('Y-m'), 0),
                ];
            });
        $chartMaximum = max(1, (float) $monthlyIncomeData->max('amount'));
        $monthlyIncomeData = $monthlyIncomeData->map(function (array $month) use ($chartMaximum): array {
            $month['height'] = $month['amount'] > 0
                ? max(4, round(($month['amount'] / $chartMaximum) * 100))
                : 0;

            return $month;
        });

        $monthlyIncome = (float) $incomeByMonth->get(now()->format('Y-m'), 0);
        $monthlyRentPaymentCount = $paidRentPayments->filter(
            fn (Payment $payment): bool => ($payment->paid_at ?? $payment->due_date)?->format('Y-m') === now()->format('Y-m')
        )->count();
        $previousMonthIncome = (float) $incomeByMonth->get(now()->copy()->subMonth()->format('Y-m'), 0);
        $monthlyIncomeChange = $previousMonthIncome > 0
            ? round((($monthlyIncome - $previousMonthIncome) / $previousMonthIncome) * 100, 1)
            : null;
        $yearStart = now()->copy()->startOfYear();
        $yearEnd = now()->copy();
        $totalCollectedYtd = (float) (clone $ownerPayments)
            ->where('payment_type', 'rent')
            ->where('status', Payment::STATUS_PAID)
            ->where(function ($query) use ($yearStart, $yearEnd): void {
                $query->whereBetween('paid_at', [$yearStart, $yearEnd])
                    ->orWhere(function ($fallbackQuery) use ($yearStart, $yearEnd): void {
                        $fallbackQuery->whereNull('paid_at')
                            ->whereBetween('due_date', [$yearStart->toDateString(), $yearEnd->toDateString()]);
                    });
            })
            ->sum('amount');

        $datedPaidRentPayments = (clone $ownerPayments)
            ->where('payment_type', 'rent')
            ->where('status', Payment::STATUS_PAID)
            ->whereNotNull('due_date')
            ->whereNotNull('paid_at');
        $datedPaymentCount = (clone $datedPaidRentPayments)->count();
        $onTimePayments = (clone $datedPaidRentPayments)->whereRaw('DATE(paid_at) <= DATE(due_date)')->count();
        $onTimePaymentRate = $datedPaymentCount > 0
            ? round(($onTimePayments / $datedPaymentCount) * 100)
            : 0;

        $completedViewings = Viewing::query()
            ->where('status', Viewing::STATUS_COMPLETED)
            ->whereNotNull('staff_id')
            ->whereHas('application.property', fn ($query) => $query->where('owner_id', $owner->id));

        $totalViewings = (clone $completedViewings)->count();

        $reasonCounts = ViewingFeedback::query()
            ->where('interested', false)
            ->whereNotNull('reason_category')
            ->whereIn('viewing_id', (clone $completedViewings)->select('id'))
            ->selectRaw('reason_category, COUNT(*) as total')
            ->groupBy('reason_category')
            ->pluck('total', 'reason_category');

        $viewingReasonStats = collect(ViewingFeedback::REJECTION_REASONS)
            ->map(function (string $label, string $reason) use ($reasonCounts, $totalViewings): array {
                $count = (int) $reasonCounts->get($reason, 0);

                return [
                    'label' => $label,
                    'count' => $count,
                    'percentage' => $totalViewings > 0 ? round(($count / $totalViewings) * 100, 1) : 0,
                ];
            })
            ->filter(fn (array $stat): bool => $stat['count'] > 0)
            ->values();

        $viewingTimeline = (clone $completedViewings)
            ->with(['application.property', 'feedback'])
            ->orderByRaw('COALESCE(completed_at, scheduled_at) DESC')
            ->limit(5)
            ->get();

        $upcomingViewings = Viewing::query()
            ->whereIn('status', [Viewing::STATUS_SCHEDULED, Viewing::STATUS_CONFIRMED])
            ->where('scheduled_at', '>=', now())
            ->whereHas('application.property', fn ($query) => $query->where('owner_id', $owner->id))
            ->with(['application.property', 'application.client.user', 'staff.user'])
            ->orderBy('scheduled_at')
            ->limit(3)
            ->get()
            ->map(fn (Viewing $viewing): array => [
                'icon' => 'event',
                'title' => 'Viewing — '.$viewing->scheduled_at->format('d M Y'),
                'badge' => $viewing->scheduled_at->isToday() ? 'Today' : $viewing->scheduled_at->diffForHumans(),
                'description' => ($viewing->application?->property?->title ?? 'Property')
                    .' · '.($viewing->application?->client?->user?->name ?? 'Client')
                    .' at '.$viewing->scheduled_at->format('g:i A')
                    .' with '.($viewing->staff?->user?->name ?? 'staff to be assigned'),
                'sort_at' => $viewing->scheduled_at->timestamp,
                'url' => route('owner.viewings.index'),
                'severity' => 'normal',
            ]);

        $expiringLeases = Lease::query()
            ->where('owner_id', $owner->id)
            ->where('status', Lease::STATUS_ACTIVE)
            ->whereBetween('end_date', [today()->toDateString(), today()->addDays(30)->toDateString()])
            ->with('property')
            ->orderBy('end_date')
            ->limit(3)
            ->get()
            ->map(fn (Lease $lease): array => [
                'icon' => 'schedule',
                'title' => 'Lease expires — '.$lease->end_date->format('d M Y'),
                'badge' => $lease->end_date->diffForHumans(),
                'description' => ($lease->property?->title ?? 'Property').' lease renewal needs review.',
                'sort_at' => $lease->end_date->startOfDay()->timestamp,
                'url' => route('owner.leases.show', $lease),
                'severity' => 'urgent',
            ]);

        $openMaintenanceRequests = MaintenanceRequest::query()
            ->whereIn('status', [MaintenanceRequest::STATUS_OPEN, MaintenanceRequest::STATUS_IN_PROGRESS])
            ->whereHas('property', fn ($query) => $query->where('owner_id', $owner->id))
            ->with('property')
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 ELSE 2 END")
            ->latest('reported_at')
            ->limit(3)
            ->get()
            ->map(fn (MaintenanceRequest $request): array => [
                'icon' => 'build',
                'title' => 'Maintenance — '.$request->title,
                'badge' => str_replace('_', ' ', ucfirst($request->status)),
                'description' => ($request->property?->title ?? 'Property')
                    .' · '.ucfirst($request->priority).' priority',
                'sort_at' => $request->reported_at?->timestamp ?? now()->timestamp,
                'url' => route('owner.properties.show', $request->property),
                'severity' => $request->priority === MaintenanceRequest::PRIORITY_URGENT ? 'urgent' : 'normal',
            ]);

        $upcomingAlerts = $upcomingViewings
            ->concat($expiringLeases)
            ->concat($openMaintenanceRequests)
            ->sortBy('sort_at')
            ->take(5)
            ->values();

        return view('owner.dashboard', compact(
            'properties',
            'totalProperties',
            'activeRentals',
            'availableUnits',
            'maintenanceUnits',
            'pendingUnits',
            'occupancyRate',
            'monthlyIncome',
            'monthlyRentPaymentCount',
            'monthlyIncomeChange',
            'monthlyIncomeData',
            'totalCollectedYtd',
            'onTimePaymentRate',
            'propertyLocations',
            'propertyStatusBreakdown',
            'totalViewings',
            'viewingReasonStats',
            'viewingTimeline',
            'upcomingAlerts'
        ));
    }
}
