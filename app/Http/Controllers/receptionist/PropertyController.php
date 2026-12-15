<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Entity\Property;
use Illuminate\Http\Request;

class PropertyController extends Controller
{
    public function index(Request $request)
    {
        // main query (every ->when() only runs if that filter was filled in on the form)
        $properties = Property::query()
            ->with(['owner.user', 'branch'])
            // pending listings are still waiting for admin approval, so receptionists never see them
            ->where('status', '!=', Property::STATUS_PENDING)
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('address', 'like', "%{$search}%")
                      ->orWhere('location', 'like', "%{$search}%");
                });
            })
            // filter by listing status
            ->when($request->input('status'), fn ($q, $status) =>
                $q->where('status', $status))
            // newest properties first
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('receptionist.properties.index', compact('properties'));
    }

    // show details of a single property (read only)
    public function show(Property $property)
    {
        abort_if($property->status === Property::STATUS_PENDING, 404);
        $property->load(['owner.user', 'branch']);

        return view('receptionist.properties.show', compact('property'));
    }
}