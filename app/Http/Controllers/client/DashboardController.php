<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use App\Models\Entity\Lease;
use App\Models\Entity\Property;
use App\Models\Entity\AuditLog;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $client = Auth::user()->clientProfile;

        if (!$client) {
            // User has client role but no profile yet — redirect to setup
            return redirect()->route('profile.edit')
                ->with('status', 'Please complete your Client profile first.');
        }

        // 1. Fetch recommended available properties
        // Priority: staff-confirmed matches → preference-based match → latest available
        $recommendedProperties = collect();

        $matchedPropertyIds = Application::where('client_id', $client->id)
            ->pluck('property_id')
            ->unique();

        if ($matchedPropertyIds->isNotEmpty()) {
            $recommendedProperties = Property::whereIn('id', $matchedPropertyIds)
                ->where('status', Property::STATUS_AVAILABLE)
                ->latest()
                ->take(3)
                ->get();
        }

        if ($recommendedProperties->isEmpty()) {
            $recommendedProperties = Property::query()
                ->where('status', Property::STATUS_AVAILABLE)
                ->when($client->preferred_location, fn($q, $loc) => $q->where('location', $loc))
                ->when($client->maximum_rent, fn($q, $max) => $q->where('monthly_rent', '<=', $max))
                ->when($client->preferred_rooms, fn($q, $rooms) => $q->where('bedrooms', $rooms))
                ->latest()
                ->take(3)
                ->get();
        }

        if ($recommendedProperties->isEmpty()) {
            $recommendedProperties = Property::where('status', Property::STATUS_AVAILABLE)
                ->latest()
                ->take(3)
                ->get();
        }

        // 2. Application & Viewing counts + Current Lease(s)
        $activeApplications = Application::where('client_id', $client->id)
            ->whereIn('status', ['pending', 'approved'])
            ->count();

        $upcomingViewings = 0; // (Placeholder for now)

        // Fetch active leases for the client
        $activeLeases = Lease::with(['property', 'payments'])
            ->where('client_id', $client->id)
            ->where('status', Lease::STATUS_ACTIVE)
            ->latest()
            ->get();

        $currentLease = $activeLeases->count() === 1 ? $activeLeases->first() : null;

        // 3. Recent activity (Audit Logs related to this client)
        $recentActivity = AuditLog::with('actor')
            ->where('entity_type', 'Client')
            ->where('entity_id', $client->id)
            ->latest()
            ->take(5)
            ->get();

        return view('client.home', compact(
            'client',
            'recommendedProperties',
            'activeApplications',
            'upcomingViewings',
            'activeLeases',
            'currentLease',
            'recentActivity'
        ));
    }
}