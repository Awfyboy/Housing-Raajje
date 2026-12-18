<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use App\Models\Entity\Client;
use App\Models\Entity\Property;
use Illuminate\Http\Request;

class PropertyMatchingController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('q');

        $clients = Client::query()
            ->with('user')
            ->when($search, function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                      ->orWhereHas('user', fn($u) => $u->where('email', 'like', "%{$search}%"));
                });
            })
            ->orderBy('full_name')
            ->get();

        foreach ($clients as $client) {
            $confirmedIds = Application::where('client_id', $client->id)
                ->pluck('property_id')
                ->unique()
                ->all();

            $client->confirmedPropertyIds  = $confirmedIds;
            $client->confirmedProperties   = Property::whereIn('id', $confirmedIds)->get();
            $client->suggestedProperties   = $this->findMatchesForClient($client, $confirmedIds);
        }

        return view('staff.property-matching.index', compact('clients', 'search'));
    }

    public function confirm(Request $request, Client $client)
    {
        $propertyIds = $request->input('property_ids', []);

        // Add new matches — do NOT wipe existing confirmed ones.
        foreach ($propertyIds as $propertyId) {
            Application::firstOrCreate(
                ['client_id' => $client->id, 'property_id' => $propertyId],
                [
                    'status'       => 'pending',
                    'message'      => 'Matched by staff for recommendation.',
                    'submitted_at' => now(),
                ]
            );
        }

        return back()->with('success', 'Matches confirmed for ' . ($client->full_name ?? $client->user->name) . '.');
    }

    public function remove(Client $client, Property $property)
    {
        Application::where('client_id', $client->id)
            ->where('property_id', $property->id)
            ->delete();

        return back()->with('success', 'Recommendation removed.');
    }

    private function findMatchesForClient(Client $client, array $excludeIds = [])
    {
        return Property::query()
            ->where('status', Property::STATUS_AVAILABLE)
            ->when(!empty($excludeIds), fn($q) => $q->whereNotIn('id', $excludeIds))
            ->when($client->preferred_location, fn($q, $loc) => $q->where('location', $loc))
            ->when($client->maximum_rent, fn($q, $max) => $q->where('monthly_rent', '<=', $max))
            ->when($client->preferred_rooms, fn($q, $rooms) => $q->where('bedrooms', $rooms))
            ->latest()
            ->get();
    }
}