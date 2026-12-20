<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Entity\Lease;
use App\Models\Entity\Owner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaseController extends Controller
{
    public function index(Request $request)
    {
        $owner = $this->resolveOwner();

        $query = Lease::query()
            ->with(['property', 'client.user', 'payments'])
            ->where('owner_id', $owner->id)
            ->latest('created_at');

        $status = $request->query('status');
        if ($status && in_array($status, ['draft', 'pending_signature', 'active', 'terminated', 'expired'], true)) {
            $query->where('status', $status);
        }

        $leases = $query->paginate(12)->withQueryString();

        return view('owner.leases.index', compact('leases'));
    }

    public function show(Lease $lease)
    {
        $owner = $this->resolveOwner();

        // Owner can only view their own leases
        abort_if((int) $lease->owner_id !== (int) $owner->id, 403);

        $lease->load(['property', 'client.user', 'payments']);

        $paidTotal    = (float) $lease->payments->where('status', 'paid')->sum('amount');
        $pendingTotal = (float) $lease->payments->whereIn('status', ['pending', 'overdue'])->sum('amount');

        return view('owner.leases.show', compact('lease', 'paidTotal', 'pendingTotal'));
    }

    // Resolve the Owner record for the authenticated user.
    private function resolveOwner(): Owner
    {
        $owner = Owner::where('user_id', Auth::id())->first();

        abort_if(! $owner, 403, 'Owner profile not found for this account.');

        return $owner;
    }
}