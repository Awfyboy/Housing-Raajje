<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use App\Models\Entity\Client;
use App\Models\Entity\Property;
use App\Models\Entity\Viewing;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $branchId = $user->branch_id;

        if (! $branchId) {
            abort(403, 'You are not assigned to a branch.');
        }

        // 1. Properties in branch
        $myProperties = Property::where('branch_id', $branchId)->count();

        // 2. Assigned upcoming viewings
        $staffId = $user->staffProfile?->id;
        $assignedViewings = $staffId
            ? Viewing::query()
                ->where('staff_id', $staffId)
                ->whereHas('application.property', fn ($query) => $query->where('branch_id', $branchId))
            : null;
        $myViewings = $assignedViewings
            ? (clone $assignedViewings)
                ->whereIn('status', [Viewing::STATUS_SCHEDULED, Viewing::STATUS_CONFIRMED])
                ->where('scheduled_at', '>=', now())
                ->count()
            : 0;
        $pendingConfirmations = $assignedViewings
            ? (clone $assignedViewings)
                ->whereIn('status', [Viewing::STATUS_SCHEDULED, Viewing::STATUS_CONFIRMED])
                ->whereDate('scheduled_at', today())
                ->count()
            : 0;

        // 3. Clients & Applications
        $myClients = Client::whereHas('applications.property', function ($q) use ($branchId) {
            $q->where('branch_id', $branchId);
        })->count();

        $activeApplications = Application::whereHas('property', function ($q) use ($branchId) {
            $q->where('branch_id', $branchId);
        })->where('status', 'pending')->count();

        // 4. Leases (wip)
        $myLeases = 0;
        $expiringSoon = 0;

        return view('staff.dashboard', compact(
            'myProperties', 'myViewings', 'pendingConfirmations',
            'myClients', 'activeApplications',
            'myLeases', 'expiringSoon'
        ));
    }
}
