<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Lease;
use App\Models\Entity\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    // List all active leased properties for this client
    public function index()
    {
        $client = Auth::user()->clientProfile;
        abort_unless($client, 403, 'Client profile not found.');

        $leases = Lease::with([
            'property.branch',
            'property.owner.user',
            'payments' => fn ($q) => $q->orderBy('due_date')->orderBy('id'),
        ])
            ->where('client_id', $client->id)
            ->where('status', Lease::STATUS_ACTIVE)
            ->latest()
            ->get();

        // Compute dynamic overdue status for pending payments
        foreach ($leases as $lease) {
            $this->decoratePayments($lease->payments);
        }

        return view('client.payments.index', compact('leases'));
    }

    // Show leased property details + payment schedule
    public function show(Lease $lease)
    {
        $client = Auth::user()->clientProfile;
        abort_unless($client && $lease->client_id === $client->id, 403, 'Unauthorized action.');

        $lease->load([
            'property.branch',
            'property.owner.user',
            'owner.user',
            'staff.user',
            'payments' => fn ($q) => $q->orderBy('due_date')->orderBy('id'),
        ]);

        $this->decoratePayments($lease->payments);

        // Earliest unpaid payment (advance, deposit, or next upcoming rent)
        $nextPayment = $lease->payments->first(fn ($p) => $p->status !== Payment::STATUS_PAID);

        // Summary totals
        $paidTotal = (float) $lease->payments->where('status', Payment::STATUS_PAID)->sum('amount');
        $unpaidTotal = (float) $lease->payments->where('status', '!=', Payment::STATUS_PAID)->sum('amount');

        return view('client.payments.show', compact(
            'lease',
            'nextPayment',
            'paidTotal',
            'unpaidTotal'
        ));
    }

    // Client submits a transaction reference to notify staff of payment
    public function submitPayment(Request $request, Payment $payment)
    {
        $client = Auth::user()->clientProfile;
        $lease = $payment->lease;

        abort_unless($client && $lease && $lease->client_id === $client->id, 403, 'Unauthorized action.');

        if ($payment->status === Payment::STATUS_PAID) {
            return back()->with('error', 'This payment is already marked as paid.');
        }

        // Block duplicate reference submission while awaiting staff verification
        if (! empty($payment->transaction_reference)) {
            return back()->with('error', 'You have already submitted a payment reference. Please wait for staff verification.');
        }

        // Lock monthly rent until the due date arrives
        $today = Carbon::today();
        if ($payment->payment_type === 'rent' && $payment->due_date && $payment->due_date->copy()->startOfDay()->gt($today)) {
            $daysLeft = (int) $today->diffInDays($payment->due_date->copy()->startOfDay());

            return back()->with('error', "Monthly rent payment unlocks on {$payment->due_date->format('d M Y')} (in {$daysLeft} day(s)).");
        }

        $data = $request->validate([
            'transaction_reference' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $payment->update([
            'transaction_reference' => $data['transaction_reference'],
            'notes' => $data['notes'] ?? $payment->notes,
        ]);

        AuditLog::create([
            'actor_id' => Auth::id(),
            'action' => 'SUBMIT_PAYMENT_REF',
            'entity_type' => 'Payment',
            'entity_id' => $payment->id,
            'description' => "Client submitted payment reference {$data['transaction_reference']} for {$payment->payment_type} (Lease {$lease->lease_number}).",
            'ip_address' => $request->ip(),
        ]);

        $lease->loadMissing('staff.user');
        $this->notifyUsers(
            [$lease->staff?->user],
            'Payment submitted for verification',
            "A {$payment->payment_type} payment was submitted for lease {$lease->lease_number}.",
            'payment_submitted'
        );

        return back()->with('success', 'Payment reference submitted. Staff will verify and confirm your payment.');
    }

    // Payment day count and due
    private function decoratePayments($payments): void
    {
        $today = Carbon::today();

        foreach ($payments as $payment) {
            if ($payment->status === Payment::STATUS_PAID) {
                $payment->display_status = Payment::STATUS_PAID;
                $payment->days_diff = null;
                $payment->due_text = null;

                continue;
            }

            if (! $payment->due_date) {
                $payment->display_status = $payment->status;
                $payment->days_diff = null;
                $payment->due_text = 'No due date';

                continue;
            }

            $due = $payment->due_date->copy()->startOfDay();

            if ($due->lt($today)) {
                $daysOverdue = (int) $due->diffInDays($today);
                $payment->display_status = Payment::STATUS_OVERDUE;
                $payment->days_diff = -$daysOverdue;
                $payment->due_text = "Overdue by {$daysOverdue} ".($daysOverdue === 1 ? 'day' : 'days');
            } elseif ($due->equalTo($today)) {
                $payment->display_status = 'due_today';
                $payment->days_diff = 0;
                $payment->due_text = 'Due today';
            } else {
                $daysLeft = (int) $today->diffInDays($due);
                $payment->display_status = Payment::STATUS_PENDING;
                $payment->days_diff = $daysLeft;
                $payment->due_text = "Due in {$daysLeft} ".($daysLeft === 1 ? 'day' : 'days');
            }
        }
    }
}
