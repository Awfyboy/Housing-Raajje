<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Lease;
use App\Models\Entity\Payment;
use App\Notifications\DatabaseNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    // List payments for leases in staff's branch
    public function index(Request $request)
    {
        $branchId = Auth::user()->branch_id;
        $today = now()->toDateString();

        $payments = Payment::query()
            ->with(['lease.property', 'lease.client.user', 'recordedBy'])
            ->whereHas('lease.property', fn ($q) => $q->where('branch_id', $branchId))
            ->when($request->input('type'), fn ($q, $t) => $q->where('payment_type', $t))
            ->when($request->input('search'), function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->where('transaction_reference', 'like', "%{$search}%")
                        ->orWhereHas('lease', fn ($l) => $l->where('lease_number', 'like', "%{$search}%"))
                        ->orWhereHas('lease.property', fn ($p) => $p->where('title', 'like', "%{$search}%"));
                });
            })
            ->when($request->input('status'), function ($q, $status) use ($today) {
                if ($status === 'paid') {
                    $q->where('status', Payment::STATUS_PAID);
                } elseif ($status === 'overdue') {
                    $q->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_OVERDUE])
                        ->whereNotNull('due_date')
                        ->whereDate('due_date', '<', $today);
                } elseif ($status === 'pending') {
                    $q->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_OVERDUE])
                        ->where(function ($sub) use ($today) {
                            $sub->whereNull('due_date')
                                ->orWhereDate('due_date', '>=', $today);
                        });
                } else {
                    $q->where('status', $status);
                }
            })
            ->orderByRaw("
                CASE
                    WHEN status != 'paid' AND transaction_reference IS NOT NULL AND transaction_reference != '' THEN 0
                    WHEN status != 'paid' AND due_date IS NOT NULL AND date(due_date) < ? THEN 1
                    WHEN status != 'paid' THEN 2
                    ELSE 3
                END
            ", [$today])
            ->orderBy('due_date')
            ->paginate(15)
            ->withQueryString();

        // Base query for branch stats
        $baseQuery = Payment::whereHas('lease.property', fn ($q) => $q->where('branch_id', $branchId));

        $unpaidQuery = (clone $baseQuery)->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_OVERDUE]);

        $stats = [
            'collected' => (float) (clone $baseQuery)
                ->where('status', Payment::STATUS_PAID)
                ->sum('amount'),

            'awaiting_verification' => (float) (clone $unpaidQuery)
                ->whereNotNull('transaction_reference')
                ->where('transaction_reference', '!=', '')
                ->sum('amount'),

            'overdue' => (float) (clone $unpaidQuery)
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', $today)
                ->sum('amount'),

            'pending' => (float) (clone $unpaidQuery)
                ->where(function ($q) use ($today) {
                    $q->whereNull('due_date')
                        ->orWhereDate('due_date', '>=', $today);
                })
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

        if ($payment->lease->status !== Lease::STATUS_ACTIVE) {
            return back()->with('error', 'Lease must be fully signed (active) before confirming payments.');
        }

        if (! $payment->payment_method) {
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
            'status' => Payment::STATUS_PAID,
            'paid_at' => now(),
            'transaction_reference' => $data['transaction_reference'] ?: $payment->transaction_reference,
            'notes' => $data['notes'] ?? $payment->notes,
            'recorded_by' => Auth::id(),
        ]);
        // Audit log for confirm payment
        AuditLog::create([
            'actor_id' => Auth::id(),
            'action' => 'CONFIRM_PAYMENT',
            'entity_type' => 'Payment',
            'entity_id' => $payment->id,
            'description' => "Confirmed payment #{$payment->id} ({$payment->payment_type}) of MVR {$payment->amount} as paid.",
            'ip_address' => request()->ip(),
        ]);

        $payment->load(['lease.owner.user', 'lease.client.user']);
        $recipients = collect([
            $payment->lease?->owner?->user,
            $payment->lease?->client?->user,
        ])->filter()->unique('id');
        Notification::send($recipients, new DatabaseNotification(
            'Rent payment confirmed',
            "A {$payment->payment_type} payment of MVR ".number_format((float) $payment->amount, 2).' was confirmed.',
            route('staff.payments.index'),
            'payment_confirmed'
        ));

        return back()->with('status', 'Payment confirmed as received.');
    }
}
