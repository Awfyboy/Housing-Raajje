<?php

namespace App\Http\Controllers\BranchManager;

use App\Http\Controllers\Controller;
use App\Models\Entity\Property;
use App\Models\Entity\PropertyRegistration; 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PropertyController extends Controller
{
    public function view(Request $request)
    {
        $branchId = Auth::user()->branch_id;

        if (!$branchId) {
            abort(403, 'You are not assigned to a branch.');
        }

        $search = $request->input('search');
        $statusFilter = $request->input('status');

        $properties = Property::query()
            ->with(['owner.user'])
            ->where('branch_id', $branchId)
            ->where('status', '!=', Property::STATUS_PENDING)
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('address', 'like', "%{$search}%")
                      ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->when($statusFilter, function ($query, $statusFilter) {
                return $query->where('status', $statusFilter);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('branch-manager.properties.view', compact('properties', 'search', 'statusFilter'));
    }

    public function registrations(Request $request)
    {
        $branchId = Auth::user()->branch_id;
        if (!$branchId) abort(403, 'You are not assigned to a branch.');

        $statusFilter = $request->input('status');

        $registrations = PropertyRegistration::query()
            ->with(['property.owner.user', 'submitter', 'reviewer'])
            ->whereHas('property', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            })
            ->when($statusFilter, function ($query, $statusFilter) {
                return $query->where('status', $statusFilter);
            })
            ->latest('submitted_at')
            ->paginate(15)
            ->withQueryString();

        return view('branch-manager.properties.registrations', compact('registrations', 'statusFilter'));
    }

    // Show a specific property's details
    public function show(Property $property)
    {
        if ($property->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized action.');
        }

        $property->load(['owner.user', 'branch']);
        return view('branch-manager.properties.show', compact('property'));
    }

    // Show a specific registration's details
    public function showRegistration(PropertyRegistration $registration)
    {
        if ($registration->property->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized action.');
        }

        $registration->load(['property.owner.user', 'submitter', 'reviewer']);
        return view('branch-manager.properties.show', compact('registration'));
    }
}