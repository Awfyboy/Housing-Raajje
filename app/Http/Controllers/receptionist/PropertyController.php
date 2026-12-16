<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Entity\Property;
use Illuminate\Http\Request;

class PropertyController extends Controller
{
    public function index(Request $request)
    {
        // the branch this receptionist is assigned to (stored on their user account)
        $branchId = auth()->user()->branch_id;

        $properties = Property::query()
            ->with(['owner.user', 'branch'])
            // a receptionist with no branch gets nothing instead of unassigned properties
            ->when($branchId,
                fn ($q) => $q->where('branch_id', $branchId),
                fn ($q) => $q->whereRaw('1 = 0'))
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

    // show details of a single property (read only), only properties from the receptionist's own branch can be opened
    public function show(Property $property)
    {
        $branchId = auth()->user()->branch_id;

        // a property from another branch (or a receptionist with no branch) gets a 404,
        abort_unless($branchId && (int) $property->branch_id === (int) $branchId, 404);
        abort_if($property->status === Property::STATUS_PENDING, 404);
        $property->load(['owner.user', 'branch']);

        return view('receptionist.properties.show', compact('property'));
    }
}