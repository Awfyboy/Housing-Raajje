<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Lease;
use App\Models\Entity\Owner;
use App\Models\Entity\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LeaseController extends Controller
{
    public function index(Request $request): View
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

    public function show(Lease $lease): View
    {
        $owner = $this->resolveOwner();

        // Owner can only view their own leases
        abort_if((int) $lease->owner_id !== (int) $owner->id, 403);

        $lease->load(['property', 'client.user', 'payments']);

        $paidTotal = (float) $lease->payments->where('status', 'paid')->sum('amount');
        $pendingTotal = (float) $lease->payments->whereIn('status', ['pending', 'overdue'])->sum('amount');

        return view('owner.leases.show', compact('lease', 'paidTotal', 'pendingTotal'));
    }

    public function sign(Request $request, Lease $lease): RedirectResponse
    {
        $owner = $this->resolveOwner();

        abort_unless((int) $lease->owner_id === (int) $owner->id, 403, 'Unauthorized action.');

        if (! in_array($lease->status, [Lease::STATUS_PENDING_SIGNATURE, Lease::STATUS_DRAFT], true)) {
            return back()->with('error', 'This lease is not open for signing.');
        }

        if ($lease->owner_signed_at) {
            return back()->with('error', 'You have already signed this lease.');
        }

        $data = $request->validate([
            'payment_due_date' => ['nullable', 'date'],
        ]);

        $result = DB::transaction(function () use ($lease, $owner, $data, $request): string {
            $lockedLease = Lease::query()
                ->lockForUpdate()
                ->findOrFail($lease->id);

            abort_unless((int) $lockedLease->owner_id === (int) $owner->id, 403, 'Unauthorized action.');

            if (! in_array($lockedLease->status, [Lease::STATUS_PENDING_SIGNATURE, Lease::STATUS_DRAFT], true)) {
                return 'closed';
            }

            if ($lockedLease->owner_signed_at) {
                return 'already_signed';
            }

            $lockedLease->update(['owner_signed_at' => now()]);

            if (! empty($data['payment_due_date'])) {
                $lockedLease->payments()
                    ->where('status', Payment::STATUS_PENDING)
                    ->update(['due_date' => $data['payment_due_date']]);
            }

            AuditLog::create([
                'actor_id' => Auth::id(),
                'action' => 'SIGN_LEASE_OWNER',
                'entity_type' => 'Lease',
                'entity_id' => $lockedLease->id,
                'description' => "Owner signed lease {$lockedLease->lease_number}.",
                'details' => ['payment_due_date' => $data['payment_due_date'] ?? null],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return 'signed';
        });

        if ($result === 'closed') {
            return back()->with('error', 'This lease is not open for signing.');
        }

        if ($result === 'already_signed') {
            return back()->with('error', 'You have already signed this lease.');
        }

        $lease->refresh();
        $message = $lease->client_signed_at
            ? 'Lease signed successfully. Awaiting staff final approval.'
            : 'Lease signed successfully. Awaiting client signature and staff final approval.';

        return back()->with('success', $message);
    }

    // Resolve the Owner record for the authenticated user.
    private function resolveOwner(): Owner
    {
        $owner = Owner::where('user_id', Auth::id())->first();

        abort_if(! $owner, 403, 'Owner profile not found for this account.');

        return $owner;
    }
}
