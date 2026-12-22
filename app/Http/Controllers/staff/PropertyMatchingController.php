<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use App\Models\Entity\Client;
use App\Models\Entity\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PropertyMatchingController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('q');
        $branchId = Auth::user()->branch_id;
        $branchLocation = $this->resolveBranchLocation($branchId);
        $branchClientIds = $this->branchClientIds($branchId);

        // Only show clients belonging to the staff member's branch
        $clients = Client::query()
            ->with('user')
            ->where(function ($q) use ($branchLocation, $branchClientIds) {
                if ($branchLocation) {
                    $q->where('preferred_location', $branchLocation);
                }
                if (! empty($branchClientIds)) {
                    $q->orWhereIn('id', $branchClientIds);
                }
                if (! $branchLocation && empty($branchClientIds)) {
                    $q->whereRaw('1 = 0');
                }
            })
            ->when($search, function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$search}%"));
                });
            })
            ->orderBy('full_name')
            ->get();

        foreach ($clients as $client) {
            // Existing recommendations are stored as application rows for this client
            $confirmedIds = Application::where('client_id', $client->id)
                ->pluck('property_id')
                ->unique()
                ->all();

            $client->confirmedPropertyIds = $confirmedIds;
            $client->confirmedProperties = Property::whereIn('id', $confirmedIds)->get();
            $client->suggestedProperties = $this->findMatchesForClient($client, $confirmedIds, $branchId);
        }

        return view('staff.property-matching.index', compact('clients', 'search'));
    }

    public function confirm(Request $request, Client $client)
    {
        $propertyIds = $request->input('property_ids', []);
        $createdMatches = 0;

        // Add new matches—do not wipe existing confirmed ones
        foreach ($propertyIds as $propertyId) {
            $application = Application::firstOrCreate(
                ['client_id' => $client->id, 'property_id' => $propertyId],
                [
                    'status' => 'pending',
                    'message' => 'Matched by staff for recommendation.',
                    'submitted_at' => now(),
                ]
            );

            if ($application->wasRecentlyCreated) {
                $createdMatches++;
            }
        }

        if ($createdMatches > 0) {
            $client->loadMissing('user');
            $this->notifyUsers(
                [$client->user],
                'New property recommendations',
                "Your staff member added {$createdMatches} property recommendation(s) to your account.",
                'property_recommendations_added'
            );
        }

        return back()->with('success', 'Matches confirmed for '.($client->full_name ?? $client->user->name).'.');
    }

    public function remove(Client $client, Property $property)
    {
        $deleted = Application::where('client_id', $client->id)
            ->where('property_id', $property->id)
            ->delete();

        if ($deleted > 0) {
            $client->loadMissing('user');
            $this->notifyUsers(
                [$client->user],
                'Property recommendation removed',
                "{$property->title} was removed from your property recommendations.",
                'property_recommendation_removed'
            );
        }

        return back()->with('success', 'Recommendation removed.');
    }

    // Find available properties in the staff member's branch matching client preferences.
    private function findMatchesForClient(Client $client, array $excludeIds = [], ?int $branchId = null)
    {
        return Property::query()
            // Staff can only recommend properties belonging to their own branch
            ->where('branch_id', $branchId ?? Auth::user()->branch_id)
            ->where('status', Property::STATUS_AVAILABLE)
            ->when(! empty($excludeIds), fn ($q) => $q->whereNotIn('id', $excludeIds))
            ->when($client->preferred_location, fn ($q, $loc) => $q->where('location', $loc))
            ->when($client->maximum_rent, fn ($q, $max) => $q->where('monthly_rent', '<=', $max))
            ->when($client->preferred_rooms, fn ($q, $rooms) => $q->where('bedrooms', $rooms))
            ->latest()
            ->get();
    }

    private function resolveBranchLocation(?int $branchId): ?string
    {
        if (! $branchId) {
            return null;
        }

        $slug = DB::table('branches')->where('id', $branchId)->value('location');

        return match (strtolower((string) $slug)) {
            'male' => 'Malé',
            'hulhumale' => 'Hulhumalé',
            'villingili' => 'Villingili',
            default => null,
        };
    }

    private function branchClientIds(?int $branchId): array
    {
        if (! $branchId) {
            return [];
        }

        $appClientIds = DB::table('applications')
            ->join('properties', 'applications.property_id', '=', 'properties.id')
            ->where('properties.branch_id', $branchId)
            ->pluck('applications.client_id');

        $leaseClientIds = DB::table('leases')
            ->join('properties', 'leases.property_id', '=', 'properties.id')
            ->where('properties.branch_id', $branchId)
            ->pluck('leases.client_id');

        return $appClientIds->merge($leaseClientIds)->unique()->values()->all();
    }
}
