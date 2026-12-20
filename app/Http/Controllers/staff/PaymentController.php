<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    // List payments for leases in staff's branch
    public function index(Request $request)
    {
        $branchId = Auth::user()->branch_id;

        $payments = Payment::query()
            ->with(['lease.property', 'lease.client.user', 'recordedBy'])
            ->whereHas('lease.property', fn ($q) => $q->where('branch_id', $branchId))
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('type'), fn ($q, $t) => $q->where('payment_type', $t))
            ->when($request->input('search'), function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->where('transaction_reference', 'like', "%{$search}%")
                      ->orWhereHas('lease', fn ($l) => $l->where('lease_number', 'like', "%{$search}%"))
                      ->orWhereHas('lease.property', fn ($p) => $p->where('title', 'like', "%{$search}%"));
                });
            })
            ->orderByRaw("
                CASE
                    WHEN status = 'pending' AND transaction_reference IS NOT NULL AND transaction_reference != '' THEN 0
                    WHEN status = 'overdue' THEN 1
                    WHEN status = 'pending' THEN 2
                    ELSE 3
                END
            ")
            ->orderBy('due_date')
            ->paginate(15)
            ->withQueryString();

        // Base query for branch stats
        $baseQuery = Payment::whereHas('lease.property', fn ($q) => $q->where('branch_id', $branchId));

        $stats = [
            'collected' => (clone $baseQuery)->where('status', Payment::STATUS_PAID)->sum('amount'),
            'pending'   => (clone $baseQuery)->where('status', Payment::STATUS_PENDING)->sum('amount'),
            'overdue'   => (clone $baseQuery)->where('status', Payment::STATUS_OVERDUE)->sum('amount'),
            'awaiting_verification' => (clone $baseQuery)
                ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_OVERDUE])
                ->whereNotNull('transaction_reference')
                ->where('transaction_reference', '!=', '')
                ->sum('amount'),
        ];

        return view('staff.payments.index', compact('payments', 'stats'));
    }

    // Mark a pending/overdue payment as paid
    public function markPaid(Request $request, Payment $payment)
    {
        $branchId = Auth::user()->branch_id;

        abort_unless(
            $payment->lease && $payment->lease->property && $payment->lease->property->branch_id === $branchId,
            403,
            'Unauthorized branch access.'
        );

        if ($payment->status === Payment::STATUS_PAID) {
            return back()->with('error', 'This payment is already marked as paid.');
        }

        if ($payment->lease->status !== \App\Models\Entity\Lease::STATUS_ACTIVE) {
            return back()->with('error', 'Lease must be fully signed (active) before confirming payments.');
        }

        if (!$payment->payment_method) {
            return back()->with('error', 'Client has not selected a payment method yet.');
        }

        $data = $request->validate([
            'transaction_reference' => [
                'nullable', 'string', 'max:255',
                Rule::unique('payments', 'transaction_reference')->ignore($payment->id),
            ],
            'notes' => 'nullable|string|max:1000',
        ]);

        $payment->update([
            'status'                => Payment::STATUS_PAID,
            'paid_at'               => now(),
            'transaction_reference' => $data['transaction_reference'] ?: $payment->transaction_reference,
            'notes'                 => $data['notes'] ?? $payment->notes,
            'recorded_by'           => Auth::id(),
        ]);

        AuditLog::create([
            'actor_id'    => Auth::id(),
            'action'      => 'CONFIRM_PAYMENT',
            'entity_type' => 'Payment',
            'entity_id'   => $payment->id,
            'description' => "Confirmed payment #{$payment->id} ({$payment->payment_type}) of MVR {$payment->amount} as paid.",
            'ip_address'  => request()->ip(),
        ]);

        return back()->with('status', 'Payment confirmed as received.');
    }
}