<?php

namespace App\Http\Controllers\BranchManager;

use App\Http\Controllers\Controller;
use App\Enums\UserRoles;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ClientOwnerController extends Controller
{
    public function index()
    {
        $branchId = Auth::user()->branch_id;

        if (!$branchId) {
            abort(403, 'You are not assigned to a branch.');
        }

        // Clients who have applied for properties in this branch
        $clients = User::where('role', UserRoles::CLIENT)
            ->whereHas('clientProfile.applications.property', function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            })
            ->with('clientProfile')
            ->orderBy('name')
            ->paginate(10, ['*'], 'clients_page');

        // Owners who own properties in this branch
        $owners = User::where('role', UserRoles::PROPERTY_OWNER)
            ->whereHas('ownerProfile.properties', function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            })
            ->with('ownerProfile')
            ->orderBy('name')
            ->paginate(10, ['*'], 'owners_page');

        return view('branch-manager.clients-owners.index', compact('clients', 'owners'));
    }
}