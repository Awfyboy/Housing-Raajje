<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Entity\AuditLog;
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
        // Change "owner" to "ownerProfile"
        $owner = Auth::user()->ownerProfile;

        if (! $owner) {
            // User has property_owner role but no profile yet — redirect to setup
            return redirect()->route('profile.edit')
                ->with('status', 'Please complete your Owner profile first.');
        }

        // 2. Counts for this specific owner
        // We use the owner's properties relationship to ensure data is restricted
        $properties = $owner->properties;

        $totalProperties = $properties->count();

        // Status counts
        $activeRentals = $properties->where('status', Property::STATUS_RENTED)->count();
        $availableUnits = $properties->where('status', Property::STATUS_AVAILABLE)->count();
        $maintenanceUnits = $properties->where('status', Property::STATUS_UNAVAILABLE)->count();
        $pendingUnits = $properties->where('status', Property::STATUS_PENDING)->count();

        // Calculate Occupancy Rate
        $occupancyRate = $totalProperties > 0
            ? round(($activeRentals / $totalProperties) * 100)
            : 0;

        // Calculate Monthly Income (Sum of rent for rented properties)
        $monthlyIncome = $properties->where('status', Property::STATUS_RENTED)->sum('monthly_rent');

        // 3. Recent activity (Audit Logs related to this owner's properties)
        // We filter the logs to only show actions performed on properties owned by this user
        $propertyIds = $properties->pluck('id')->toArray();

        $recentActivity = AuditLog::with('actor')
            ->where('entity_type', 'Property')
            ->whereIn('entity_id', $propertyIds)
            ->latest()
            ->take(5)
            ->get();

        $completedViewings = Viewing::query()
            ->where('status', Viewing::STATUS_COMPLETED)
            ->whereNotNull('staff_id')
            ->whereHas('application', fn ($query) => $query->whereIn('property_id', $propertyIds));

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

        return view('owner.dashboard', compact(
            'properties',
            'totalProperties',
            'activeRentals',
            'availableUnits',
            'maintenanceUnits',
            'pendingUnits',
            'occupancyRate',
            'monthlyIncome',
            'recentActivity',
            'totalViewings',
            'viewingReasonStats',
            'viewingTimeline'
        ));
    }
}
