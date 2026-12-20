<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Lease;
use App\Models\Entity\Payment;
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
            'payments' => fn($q) => $q->orderBy('due_date'),
        ])
        ->where('client_id', $client->id)
        ->where('status', Lease::STATUS_ACTIVE)
        ->latest()
        ->get();

        // Compute dynamic overdue status for pending payments
        foreach ($leases as $lease) {
            foreach ($lease->payments as $payment) {
                if ($payment->status === Payment::STATUS_PENDING && $payment->due_date && $payment->due_date->lt(now()->startOfDay())) {
                    $payment->display_status = Payment::STATUS_OVERDUE;
                } else {
                    $payment->display_status = $payment->status;
                }
            }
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
            'payments' => fn($q) => $q->orderBy('due_date'),
        ]);

        foreach ($lease->payments as $payment) {
            if ($payment->status === Payment::STATUS_PENDING && $payment->due_date && $payment->due_date->lt(now()->startOfDay())) {
                $payment->display_status = Payment::STATUS_OVERDUE;
            } else {
                $payment->display_status = $payment->status;
            }
        }

        return view('client.payments.show', compact('lease'));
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

        return back()->with('success', 'Payment reference submitted. Staff will verify and confirm your payment.');
    }
}