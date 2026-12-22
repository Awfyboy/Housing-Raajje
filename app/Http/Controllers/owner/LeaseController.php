<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Lease;
use App\Models\Entity\Owner;
use App\Models\Entity\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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

        $lease->load([
            'property.branch',
            'owner.user',
            'client.user',
            'payments' => fn ($q) => $q->orderBy('due_date')->orderBy('id'),
        ]);

        $this->decoratePayments($lease->payments);

        $paidTotal    = (float) $lease->payments->where('status', Payment::STATUS_PAID)->sum('amount');
        $pendingTotal = (float) $lease->payments->whereIn('display_status', [Payment::STATUS_PENDING, 'due_today', Payment::STATUS_OVERDUE])->sum('amount');
        $overdueTotal = (float) $lease->payments->where('display_status', Payment::STATUS_OVERDUE)->sum('amount');

        return view('owner.leases.show', compact('lease', 'paidTotal', 'pendingTotal', 'overdueTotal'));
    }

    // Attach dynamic status + countdown/overdue text to payments.
    private function decoratePayments($payments): void
    {
        $today = Carbon::today();

        foreach ($payments as $payment) {
            if ($payment->status === Payment::STATUS_PAID) {
                $payment->display_status = Payment::STATUS_PAID;
                $payment->due_text = null;
                continue;
            }

            if (! $payment->due_date) {
                $payment->display_status = $payment->status;
                $payment->due_text = null;
                continue;
            }

            $due = $payment->due_date->copy()->startOfDay();

            if ($due->lt($today)) {
                $daysOverdue = (int) $due->diffInDays($today);
                $payment->display_status = Payment::STATUS_OVERDUE;
                $payment->due_text = "Overdue by {$daysOverdue} " . ($daysOverdue === 1 ? 'day' : 'days');
            } elseif ($due->equalTo($today)) {
                $payment->display_status = 'due_today';
                $payment->due_text = 'Due today';
            } else {
                $daysLeft = (int) $today->diffInDays($due);
                $payment->display_status = Payment::STATUS_PENDING;
                $payment->due_text = "Due in {$daysLeft} " . ($daysLeft === 1 ? 'day' : 'days');
            }
        }
    }

    // Resolve the Owner record for the authenticated user.
    private function resolveOwner(): Owner
    {
        $owner = Owner::where('user_id', Auth::id())->first();

        abort_if(! $owner, 403, 'Owner profile not found for this account.');

        return $owner;
    }
}