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

        // All clients in the system
        $clients = User::where('role', UserRoles::CLIENT)
            ->with('clientProfile')
            ->orderBy('name')
            ->paginate(10, ['*'], 'clients_page');

        // All owners in the system
        $owners = User::where('role', UserRoles::PROPERTY_OWNER)
            ->with('ownerProfile')
            ->orderBy('name')
            ->paginate(10, ['*'], 'owners_page');

        return view('branch-manager.clients-owners.index', compact('clients', 'owners'));
    }
}