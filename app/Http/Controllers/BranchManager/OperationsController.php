<?php

namespace App\Http\Controllers\BranchManager;

use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Lease;
use App\Models\Entity\MaintenanceRequest;
use App\Models\Entity\Payment;
use App\Models\Entity\Property;
use App\Models\Entity\Viewing;
use App\Models\Entity\ViewingFeedback;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View as ViewResponse;

class OperationsController extends Controller
{
    public function applications(Request $request): ViewResponse
    {
        $branchId = $this->branchId();
        $statusFilter = $request->input('status');
        $statusFilter = is_string($statusFilter) ? $statusFilter : '';

        $applications = Application::query()
            ->with(['property', 'client.user', 'reviewer'])
            ->whereHas('property', fn (Builder $query) => $query->where('branch_id', $branchId))
            ->when($statusFilter, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest('submitted_at')
            ->paginate(15)
            ->withQueryString();

        return view('branch-manager.operations.applications', compact('applications', 'statusFilter'));
    }

    public function showApplication(Application $application): ViewResponse
    {
        abort_unless(
            $application->property && (int) $application->property->branch_id === $this->branchId(),
            403,
            'This application belongs to another branch.'
        );

        $application->load(['property.branch', 'property.owner.user', 'client.user', 'reviewer']);

        return view('branch-manager.operations.show', [
            'operationType' => 'application',
            'record' => $application,
            'title' => 'Application #'.$application->id,
            'description' => 'Review application details, client profile, and current status.',
            'backUrl' => route('branch-manager.operations.applications'),
            'backLabel' => 'Back to applications',
        ]);
    }

    public function maintenance(Request $request): ViewResponse
    {
        $branchId = $this->branchId();
        $statusFilter = $request->input('status');
        $priorityFilter = $request->input('priority');
        $search = $request->input('q');
        $statusFilter = is_string($statusFilter) ? $statusFilter : '';
        $priorityFilter = is_string($priorityFilter) ? $priorityFilter : '';
        $search = is_string($search) ? trim($search) : '';
        $base = $this->maintenanceForBranch($branchId);

        $requests = (clone $base)
            ->with(['property.owner.user', 'reporter', 'assignedStaff.user'])
            ->when($statusFilter, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($priorityFilter, fn (Builder $query, string $priority) => $query->where('priority', $priority))
            ->when($search, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('property', fn (Builder $property) => $property->where('title', 'like', "%{$search}%"))
                        ->orWhereHas('property.owner.user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('reported_at')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => (clone $base)->count(),
            'open' => (clone $base)->whereIn('status', [MaintenanceRequest::STATUS_OPEN, MaintenanceRequest::STATUS_IN_PROGRESS])->count(),
            'resolved' => (clone $base)->where('status', MaintenanceRequest::STATUS_RESOLVED)->count(),
            'urgent' => (clone $base)->where('priority', MaintenanceRequest::PRIORITY_URGENT)
                ->whereIn('status', [MaintenanceRequest::STATUS_OPEN, MaintenanceRequest::STATUS_IN_PROGRESS])->count(),
        ];

        return view('branch-manager.operations.maintenance', compact(
            'requests',
            'stats',
            'statusFilter',
            'priorityFilter',
            'search'
        ));
    }

    public function showMaintenance(MaintenanceRequest $maintenance): ViewResponse
    {
        abort_unless(
            $maintenance->property && (int) $maintenance->property->branch_id === $this->branchId(),
            403,
            'This maintenance request belongs to another branch.'
        );

        $maintenance->load([
            'property.branch',
            'property.owner.user',
            'reporter',
            'assignedStaff.user',
            'lease.client.user',
        ]);

        $auditLogs = AuditLog::query()
            ->where('entity_type', 'MaintenanceRequest')
            ->where('entity_id', $maintenance->id)
            ->with('actor')
            ->orderByDesc('created_at')
            ->take(30)
            ->get();

        return view('branch-manager.operations.show', [
            'operationType' => 'maintenance',
            'record' => $maintenance,
            'auditLogs' => $auditLogs,
            'eyebrow' => 'Maintenance Oversight',
            'title' => 'Maintenance #'.$maintenance->id,
            'description' => 'Review maintenance request details, property, staff assignment, and activity.',
            'backUrl' => route('branch-manager.operations.maintenance'),
            'backLabel' => 'Back to maintenance',
        ]);
    }

    public function viewings(Request $request): ViewResponse
    {
        $branchId = $this->branchId();
        $statusOptions = [
            Viewing::STATUS_SCHEDULED,
            Viewing::STATUS_CONFIRMED,
            Viewing::STATUS_COMPLETED,
            Viewing::STATUS_CANCELLED,
            Viewing::STATUS_MISSED,
        ];
        $statusFilter = $request->input('status');
        $search = $request->input('q');
        $statusFilter = is_string($statusFilter) ? $statusFilter : '';
        $search = is_string($search) ? trim($search) : '';
        $base = $this->viewingsForBranch($branchId);
        $query = clone $base;

        if (in_array($statusFilter, $statusOptions, true)) {
            $query->where('status', $statusFilter);
        } else {
            $statusFilter = '';
        }

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query->whereHas('application.property', fn (Builder $property) => $property->where('title', 'like', "%{$search}%"))
                    ->orWhereHas('application.client.user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('staff.user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"));
            });
        }

        $viewings = $query
            ->with(['application.property', 'application.client.user', 'staff.user', 'feedback'])
            ->orderByDesc('scheduled_at')
            ->paginate(15)
            ->withQueryString();

        $feedback = $this->feedbackForBranch($branchId);
        $feedbackCount = (clone $feedback)->count();
        $interestedCount = (clone $feedback)->where('interested', true)->count();
        $stats = [
            'total' => (clone $base)->count(),
            'upcoming' => (clone $base)->whereIn('status', [Viewing::STATUS_SCHEDULED, Viewing::STATUS_CONFIRMED])
                ->where('scheduled_at', '>=', now())->count(),
            'completed' => (clone $base)->where('status', Viewing::STATUS_COMPLETED)->count(),
            'interested_rate' => $feedbackCount > 0 ? round($interestedCount / $feedbackCount * 100) : 0,
        ];

        return view('branch-manager.operations.viewings', compact('viewings', 'stats', 'statusFilter', 'statusOptions', 'search'));
    }

    public function leases(Request $request): ViewResponse
    {
        $branchId = $this->branchId();
        $statusOptions = [
            Lease::STATUS_DRAFT,
            Lease::STATUS_PENDING_SIGNATURE,
            Lease::STATUS_ACTIVE,
            Lease::STATUS_EXPIRED,
            Lease::STATUS_TERMINATED,
        ];
        $statusFilter = $request->input('status');
        $search = $request->input('q');
        $statusFilter = is_string($statusFilter) ? $statusFilter : '';
        $search = is_string($search) ? trim($search) : '';
        $base = $this->leasesForBranch($branchId);
        $query = clone $base;

        if (in_array($statusFilter, $statusOptions, true)) {
            $query->where('status', $statusFilter);
        } else {
            $statusFilter = '';
        }

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('lease_number', 'like', "%{$search}%")
                    ->orWhereHas('property', fn (Builder $property) => $property->where('title', 'like', "%{$search}%"))
                    ->orWhereHas('client.user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"));
            });
        }

        $leases = $query
            ->with(['property', 'client.user', 'owner.user'])
            ->orderByDesc('start_date')
            ->paginate(15)
            ->withQueryString();
        $active = (clone $base)->where('status', Lease::STATUS_ACTIVE)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today());
        $stats = [
            'total' => (clone $base)->count(),
            'active' => (clone $active)->count(),
            'expiring' => (clone $active)->whereBetween('end_date', [today(), today()->addDays(30)])->count(),
            'pending' => (clone $base)->where('status', Lease::STATUS_PENDING_SIGNATURE)->count(),
            'monthly_rent' => (float) (clone $active)->sum('monthly_rent'),
        ];

        return view('branch-manager.operations.leases', compact('leases', 'stats', 'statusFilter', 'statusOptions', 'search'));
    }

    public function payments(Request $request): ViewResponse
    {
        $branchId = $this->branchId();
        $statusOptions = [
            Payment::STATUS_PENDING,
            Payment::STATUS_PAID,
            Payment::STATUS_OVERDUE,
            Payment::STATUS_FAILED,
            Payment::STATUS_REFUNDED,
        ];
        $statusFilter = $request->input('status');
        $typeFilter = $request->input('type');
        $search = $request->input('q');
        $statusFilter = is_string($statusFilter) ? $statusFilter : '';
        $typeFilter = is_string($typeFilter) ? $typeFilter : '';
        $search = is_string($search) ? trim($search) : '';
        $base = $this->paymentsForBranch($branchId);
        $typeOptions = (clone $base)->select('payment_type')->distinct()->orderBy('payment_type')->pluck('payment_type');
        $query = clone $base;

        if (in_array($statusFilter, $statusOptions, true)) {
            $query->where('status', $statusFilter);
        } else {
            $statusFilter = '';
        }

        if ($typeFilter !== '' && $typeOptions->contains($typeFilter)) {
            $query->where('payment_type', $typeFilter);
        } else {
            $typeFilter = '';
        }

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('transaction_reference', 'like', "%{$search}%")
                    ->orWhereHas('lease', fn (Builder $lease) => $lease->where('lease_number', 'like', "%{$search}%"))
                    ->orWhereHas('lease.property', fn (Builder $property) => $property->where('title', 'like', "%{$search}%"))
                    ->orWhereHas('lease.client.user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"));
            });
        }

        $payments = $query
            ->with(['lease.property', 'lease.client.user', 'recordedBy'])
            ->orderByRaw("CASE WHEN status = 'overdue' THEN 0 WHEN status = 'pending' THEN 1 ELSE 2 END")
            ->orderBy('due_date')
            ->paginate(15)
            ->withQueryString();
        $outstanding = (clone $base)->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_OVERDUE]);
        $overdue = (clone $base)->where(function (Builder $query): void {
            $query->where('status', Payment::STATUS_OVERDUE)
                ->orWhere(function (Builder $pending): void {
                    $pending->where('status', Payment::STATUS_PENDING)->whereDate('due_date', '<', today());
                });
        });
        $dueThisMonth = (clone $base)->whereBetween('due_date', [now()->startOfMonth(), today()])
            ->whereNotIn('status', [Payment::STATUS_FAILED, Payment::STATUS_REFUNDED]);
        $paidThisMonth = (clone $base)->where('status', Payment::STATUS_PAID)
            ->whereBetween('due_date', [now()->startOfMonth(), today()]);
        $stats = [
            'collected' => (float) $this->paidDuring(clone $base, now()->startOfMonth(), now())->sum('amount'),
            'outstanding' => (float) (clone $outstanding)->sum('amount'),
            'overdue' => (float) (clone $overdue)->sum('amount'),
            'due_collection_rate' => (float) (clone $dueThisMonth)->sum('amount') > 0
                ? round((float) (clone $paidThisMonth)->sum('amount') / (float) (clone $dueThisMonth)->sum('amount') * 100)
                : 0,
        ];

        return view('branch-manager.operations.payments', compact(
            'payments',
            'stats',
            'statusFilter',
            'statusOptions',
            'typeFilter',
            'typeOptions',
            'search'
        ));
    }

    public function reports(): ViewResponse
    {
        $branchId = $this->branchId();
        $monthStart = now()->copy()->startOfMonth();
        $monthEnd = now()->copy()->endOfMonth();
        $yearStart = now()->copy()->startOfYear();
        $chartStart = now()->copy()->startOfMonth()->subMonths(5);

        $properties = Property::query()->where('branch_id', $branchId);
        $applications = Application::query()
            ->whereHas('property', fn (Builder $query) => $query->where('branch_id', $branchId));
        $leases = $this->leasesForBranch($branchId);
        $totalProperties = (clone $properties)->count();
        $activeLeases = (clone $leases)->where('status', Lease::STATUS_ACTIVE)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today());
        $rentedPropertyCount = (clone $activeLeases)->distinct()->count('property_id');
        $occupancyRate = $totalProperties > 0
            ? (int) round($rentedPropertyCount / $totalProperties * 100)
            : 0;
        $payments = $this->paymentsForBranch($branchId);
        $maintenance = $this->maintenanceForBranch($branchId);
        $viewings = $this->viewingsForBranch($branchId);
        $feedback = $this->feedbackForBranch($branchId);
        $decidedApplications = (clone $applications)
            ->whereIn('status', [Application::STATUS_APPROVED, Application::STATUS_REJECTED])
            ->whereNotNull('submitted_at')
            ->whereNotNull('reviewed_at')
            ->get(['submitted_at', 'reviewed_at']);
        $averageDecisionDays = $decidedApplications->isNotEmpty()
            ? round($decidedApplications->avg(
                fn (Application $application): float => $application->submitted_at
                    ->diffInMinutes($application->reviewed_at) / 1440
            ), 1)
            : null;

        $dueThisMonth = (clone $payments)->whereBetween('due_date', [$monthStart, today()])
            ->whereNotIn('status', [Payment::STATUS_FAILED, Payment::STATUS_REFUNDED]);
        $paidDueThisMonth = (clone $payments)->where('status', Payment::STATUS_PAID)
            ->whereBetween('due_date', [$monthStart, today()]);
        $collectedThisMonth = $this->paidDuring(clone $payments, $monthStart, now());
        $rentCollectedThisMonth = (clone $collectedThisMonth)->where('payment_type', 'rent');
        $collectedYtd = $this->paidDuring(clone $payments, $yearStart, now());
        $collectedRentYtd = (clone $collectedYtd)->where('payment_type', 'rent');
        $dueThisMonthAmount = (float) (clone $dueThisMonth)->sum('amount');
        $paidDueThisMonthAmount = (float) (clone $paidDueThisMonth)->sum('amount');
        $dueCollectionRate = $dueThisMonthAmount > 0
            ? round($paidDueThisMonthAmount / $dueThisMonthAmount * 100)
            : null;
        $outstanding = (clone $payments)->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_OVERDUE]);
        $overdue = (clone $payments)->where(function (Builder $query): void {
            $query->where('status', Payment::STATUS_OVERDUE)
                ->orWhere(function (Builder $pending): void {
                    $pending->where('status', Payment::STATUS_PENDING)->whereDate('due_date', '<', today());
                });
        });
        $resolvedMaintenance = (clone $maintenance)->where('status', MaintenanceRequest::STATUS_RESOLVED)
            ->whereNotNull('resolved_at');
        $resolvedForAverage = (clone $resolvedMaintenance)->whereBetween('resolved_at', [$yearStart, now()])
            ->get(['reported_at', 'resolved_at']);
        $averageResolutionHours = $resolvedForAverage->isNotEmpty()
            ? round($resolvedForAverage->avg(fn (MaintenanceRequest $item): float => $item->reported_at
                ? $item->reported_at->diffInMinutes($item->resolved_at) / 60
                : 0), 1)
            : null;

        $monthlyPayments = $this->paidDuring(clone $payments, $chartStart, now())
            ->where('payment_type', 'rent')
            ->get(['amount', 'paid_at', 'due_date']);
        $monthlyCollections = collect(range(0, 5))->map(function (int $offset) use ($chartStart, $monthlyPayments): array {
            $date = $chartStart->copy()->addMonths($offset);
            $amount = $monthlyPayments->sum(function (Payment $payment) use ($date): float {
                $paidDate = $payment->paid_at ?? $payment->due_date;

                return $paidDate && $paidDate->format('Y-m') === $date->format('Y-m')
                    ? (float) $payment->amount
                    : 0;
            });

            return ['label' => $date->format('M Y'), 'amount' => $amount];
        });
        $monthlyCollectionMax = max(1, (float) $monthlyCollections->max('amount'));

        $yearPayments = $collectedYtd->get(['amount', 'payment_type']);
        $paymentTypeTotals = $yearPayments->groupBy('payment_type')
            ->map(fn ($items): float => (float) $items->sum('amount'))
            ->sortDesc();

        $feedbackCount = (clone $feedback)->count();
        $interestedCount = (clone $feedback)->where('interested', true)->count();
        $negativeFeedback = (clone $feedback)->where('interested', false);
        $negativeFeedbackCount = (clone $negativeFeedback)->count();
        $reasonCounts = (clone $negativeFeedback)->whereNotNull('reason_category')
            ->selectRaw('reason_category, COUNT(*) as aggregate')
            ->groupBy('reason_category')
            ->pluck('aggregate', 'reason_category');
        $viewingReasonStats = collect(ViewingFeedback::REJECTION_REASONS)->map(function (string $label, string $reason) use (
            $reasonCounts,
            $negativeFeedbackCount
        ): array {
            $count = (int) ($reasonCounts[$reason] ?? 0);

            return [
                'label' => $label,
                'count' => $count,
                'percentage' => $negativeFeedbackCount > 0 ? round($count / $negativeFeedbackCount * 100) : 0,
            ];
        })->values();

        $completedViewings = (clone $viewings)->where('status', Viewing::STATUS_COMPLETED);
        $staffViewingCounts = (clone $completedViewings)
            ->whereNotNull('staff_id')
            ->select('staff_id')
            ->selectRaw('COUNT(*) as completed_count')
            ->groupBy('staff_id')
            ->with('staff.user')
            ->get();
        $staffFeedback = ViewingFeedback::query()
            ->join('viewings', 'viewings.id', '=', 'viewing_feedback.viewing_id')
            ->whereNotNull('viewings.staff_id')
            ->where('viewings.status', Viewing::STATUS_COMPLETED)
            ->whereHas('viewing.application.property', fn (Builder $query) => $query->where('branch_id', $branchId))
            ->select('viewings.staff_id')
            ->selectRaw('COUNT(*) as feedback_count, AVG(viewing_feedback.rating) as average_rating')
            ->groupBy('viewings.staff_id')
            ->get()
            ->keyBy('staff_id');
        $staffPerformance = $staffViewingCounts
            ->map(function (Viewing $staffViewing) use ($staffFeedback): array {
                $feedback = $staffFeedback->get($staffViewing->staff_id);

                return [
                    'name' => $staffViewing->staff?->user?->name ?? 'Former staff member',
                    'completed_viewings' => (int) $staffViewing->completed_count,
                    'feedback_count' => (int) ($feedback?->feedback_count ?? 0),
                    'average_rating' => $feedback?->average_rating !== null
                        ? round((float) $feedback->average_rating, 1)
                        : null,
                ];
            })
            ->sortByDesc('completed_viewings')
            ->values();
        $completedThisMonth = (clone $completedViewings)->where(function (Builder $query) use ($monthStart, $monthEnd): void {
            $query->whereBetween('completed_at', [$monthStart, $monthEnd])
                ->orWhere(function (Builder $scheduled) use ($monthStart, $monthEnd): void {
                    $scheduled->whereNull('completed_at')->whereBetween('scheduled_at', [$monthStart, $monthEnd]);
                });
        });

        $report = [
            'properties' => [
                'total' => $totalProperties,
                'pending' => (clone $properties)->where('status', Property::STATUS_PENDING)->count(),
                'available' => (clone $properties)->where('status', Property::STATUS_AVAILABLE)->count(),
                'rented' => $rentedPropertyCount,
                'unavailable' => (clone $properties)->where('status', Property::STATUS_UNAVAILABLE)->count(),
                'occupancy_rate' => $occupancyRate,
            ],
            'applications' => [
                'total' => (clone $applications)->count(),
                'pending' => (clone $applications)->whereIn('status', [
                    Application::STATUS_PENDING,
                    Application::STATUS_UNDER_REVIEW,
                ])->count(),
                'approved_this_month' => (clone $applications)
                    ->where('status', Application::STATUS_APPROVED)
                    ->whereBetween('reviewed_at', [$monthStart, now()])
                    ->count(),
                'rejected' => (clone $applications)->where('status', Application::STATUS_REJECTED)->count(),
                'average_decision_days' => $averageDecisionDays,
            ],
            'leases' => [
                'total' => (clone $leases)->count(),
                'active' => (clone $activeLeases)->count(),
                'expiring' => (clone $activeLeases)->whereBetween('end_date', [today(), today()->addDays(30)])->count(),
                'pending' => (clone $leases)->where('status', Lease::STATUS_PENDING_SIGNATURE)->count(),
                'monthly_rent' => (float) (clone $activeLeases)->sum('monthly_rent'),
                'created_this_month' => (clone $leases)->whereBetween('created_at', [$monthStart, $monthEnd])->count(),
            ],
            'payments' => [
                'collected' => (float) (clone $collectedThisMonth)->sum('amount'),
                'rent_collected' => (float) (clone $rentCollectedThisMonth)->sum('amount'),
                'collected_rent_ytd' => (float) (clone $collectedRentYtd)->sum('amount'),
                'outstanding' => (float) (clone $outstanding)->sum('amount'),
                'overdue' => (float) (clone $overdue)->sum('amount'),
                'due_this_month' => $dueThisMonthAmount,
                'paid_due_this_month' => $paidDueThisMonthAmount,
                'due_collection_rate' => $dueCollectionRate,
            ],
            'maintenance' => [
                'total' => (clone $maintenance)->count(),
                'open' => (clone $maintenance)->whereIn('status', [MaintenanceRequest::STATUS_OPEN, MaintenanceRequest::STATUS_IN_PROGRESS])->count(),
                'urgent' => (clone $maintenance)->where('priority', MaintenanceRequest::PRIORITY_URGENT)
                    ->whereIn('status', [MaintenanceRequest::STATUS_OPEN, MaintenanceRequest::STATUS_IN_PROGRESS])->count(),
                'resolved_this_month' => (clone $resolvedMaintenance)->whereBetween('resolved_at', [$monthStart, $monthEnd])->count(),
                'average_resolution_hours' => $averageResolutionHours,
            ],
            'viewings' => [
                'total' => (clone $viewings)->count(),
                'upcoming' => (clone $viewings)->whereIn('status', [Viewing::STATUS_SCHEDULED, Viewing::STATUS_CONFIRMED])
                    ->where('scheduled_at', '>=', now())->count(),
                'completed' => (clone $completedViewings)->count(),
                'completed_this_month' => (clone $completedThisMonth)->count(),
                'feedback_count' => $feedbackCount,
                'interested_rate' => $feedbackCount > 0 ? round($interestedCount / $feedbackCount * 100) : 0,
            ],
        ];

        $recentPayments = (clone $payments)->with(['lease.property', 'lease.client.user'])
            ->orderByDesc('created_at')->limit(6)->get();
        $recentLeases = (clone $leases)->with(['property', 'client.user'])
            ->orderByDesc('created_at')->limit(6)->get();
        $recentViewings = (clone $completedViewings)->with(['application.property', 'application.client.user', 'feedback'])
            ->orderByDesc('completed_at')->orderByDesc('scheduled_at')->limit(6)->get();
        $urgentMaintenance = (clone $maintenance)->with('property')
            ->whereIn('status', [MaintenanceRequest::STATUS_OPEN, MaintenanceRequest::STATUS_IN_PROGRESS])
            ->orderByRaw("CASE WHEN priority = 'urgent' THEN 0 WHEN priority = 'high' THEN 1 ELSE 2 END")
            ->orderByDesc('reported_at')->limit(6)->get();

        return view('branch-manager.operations.reports', compact(
            'report',
            'monthlyCollections',
            'monthlyCollectionMax',
            'paymentTypeTotals',
            'viewingReasonStats',
            'staffPerformance',
            'recentPayments',
            'recentLeases',
            'recentViewings',
            'urgentMaintenance'
        ));
    }

    private function branchId(): int
    {
        $branchId = Auth::user()?->branch_id;
        abort_unless($branchId, 403, 'You are not assigned to a branch.');

        return (int) $branchId;
    }

    private function leasesForBranch(int $branchId): Builder
    {
        return Lease::query()->whereHas('property', fn (Builder $query) => $query->where('branch_id', $branchId));
    }

    private function paymentsForBranch(int $branchId): Builder
    {
        return Payment::query()->whereHas('lease.property', fn (Builder $query) => $query->where('branch_id', $branchId));
    }

    private function maintenanceForBranch(int $branchId): Builder
    {
        return MaintenanceRequest::query()->whereHas('property', fn (Builder $query) => $query->where('branch_id', $branchId));
    }

    private function viewingsForBranch(int $branchId): Builder
    {
        return Viewing::query()->whereHas('application.property', fn (Builder $query) => $query->where('branch_id', $branchId));
    }

    private function feedbackForBranch(int $branchId): Builder
    {
        return ViewingFeedback::query()->whereHas('viewing.application.property', fn (Builder $query) => $query->where('branch_id', $branchId));
    }

    private function paidDuring(Builder $query, Carbon $start, Carbon $end): Builder
    {
        return $query->where('status', Payment::STATUS_PAID)
            ->where(function (Builder $query) use ($start, $end): void {
                $query->whereBetween('paid_at', [$start, $end])
                    ->orWhere(function (Builder $fallback) use ($start, $end): void {
                        $fallback->whereNull('paid_at')->whereBetween('due_date', [$start, $end]);
                    });
            });
    }
}
