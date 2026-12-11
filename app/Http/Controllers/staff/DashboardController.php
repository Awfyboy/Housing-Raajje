<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Entity\Property;
use App\Models\Entity\Application;
use App\Models\Entity\Client;
use App\Models\Entity\Viewing;
use App\Models\Entity\Lease;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $branchId = $user->branch_id;
        $staffId = $user->staffProfile?->id; // Get the Staff profile ID

        if (!$branchId) {
            abort(403, 'You are not assigned to a branch.');
        }

        // 1. Properties in branch
        $myProperties = Property::where('branch_id', $branchId)->count();
        
        // 2. Viewings (Filtered by property branch AND assigned to this staff member)
        $myViewings = Viewing::whereHas('property', fn($q) => $q->where('branch_id', $branchId))
            ->where('staff_id', $staffId)
            ->count();
            
        $pendingConfirmations = Viewing::whereHas('property', fn($q) => $q->where('branch_id', $branchId))
            ->where('staff_id', $staffId)
            ->where('status', 'scheduled')
            ->count();

        // 3. Clients & Applications
        $myClients = Client::whereHas('applications.property', function($q) use ($branchId) {
            $q->where('branch_id', $branchId);
        })->count();
        
        $activeApplications = Application::whereHas('property', function($q) use ($branchId) {
            $q->where('branch_id', $branchId);
        })->where('status', 'pending')->count();

        // 4. Leases (Filtered by property branch AND managed by this staff)
        $myLeases = Lease::whereHas('property', fn($q) => $q->where('branch_id', $branchId))
            ->where('staff_id', $staffId)
            ->count();
            
        $expiringSoon = Lease::whereHas('property', fn($q) => $q->where('branch_id', $branchId))
            ->where('staff_id', $staffId)
            ->where('status', 'active')
            ->where('end_date', '<=', now()->addDays(30))
            ->count();

        return view('staff.dashboard', compact(
            'myProperties', 'myViewings', 'pendingConfirmations',
            'myClients', 'activeApplications',
            'myLeases', 'expiringSoon'
        ));
    }
}