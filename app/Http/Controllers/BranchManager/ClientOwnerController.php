<?php

namespace App\Http\Controllers\BranchManager;

use App\Enums\UserRoles;
use App\Http\Controllers\Controller;
use App\Models\Entity\Property;
use App\Models\Entity\PropertyRegistration;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ClientOwnerController extends Controller
{
    public function index(): View
    {
        $branchId = Auth::user()->branch_id;

        if (! $branchId) {
            abort(403, 'You are not assigned to a branch.');
        }

        $clients = User::where('role', UserRoles::CLIENT)
            ->whereHas('clientProfile.applications.property', fn (Builder $query): Builder => $query->where('branch_id', $branchId))
            ->with('clientProfile')
            ->orderBy('name')
            ->paginate(10, ['*'], 'clients_page');

        $owners = User::where('role', UserRoles::PROPERTY_OWNER)
            ->whereHas('ownerProfile.properties', function (Builder $query) use ($branchId): void {
                $query->where('branch_id', $branchId)
                    ->where('status', Property::STATUS_PENDING)
                    ->whereHas('registrations', fn (Builder $registrationQuery): Builder => $registrationQuery
                        ->where('status', PropertyRegistration::STATUS_PENDING));
            })
            ->with('ownerProfile')
            ->orderBy('name')
            ->paginate(10, ['*'], 'owners_page');

        return view('branch-manager.clients-owners.index', compact('clients', 'owners'));
    }
}
