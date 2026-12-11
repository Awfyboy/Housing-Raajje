<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Entity\Property;
use App\Models\Entity\Application;
use App\Models\Entity\Client;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $branchId = $user->branch_id;

        if (!$branchId) {
            abort(403, 'You are not assigned to a branch.');
        }

        // 1. Properties in branch 
        $myProperties = Property::where('branch_id', $branchId)->count();
        
        // 2. Viewings (wip)
        $myViewings = 0;
        $pendingConfirmations = 0;

        // 3. Clients & Applications 
        $myClients = Client::whereHas('applications.property', function($q) use ($branchId) {
            $q->where('branch_id', $branchId);
        })->count();
        
        $activeApplications = Application::whereHas('property', function($q) use ($branchId) {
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