<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Lease;
use App\Models\Entity\Payment;
use App\Models\Entity\Property;
use App\Models\Entity\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LeaseController extends Controller
{
    // Helper to get the Staff profile record
    private function currentStaff(): Staff
    {
        $staff = Auth::user()->staffProfile
            ?? Auth::user()->staff
            ?? Staff::where('user_id', Auth::id())->first();

        abort_unless($staff, 403, 'Staff profile not found.');
        return $staff;
    }

    // List leases belonging to properties in staff's branch
    public function index(Request $request)
    {
        $branchId = Auth::user()->branch_id;

        $leases = Lease::query()
            ->with(['property', 'client.user', 'owner.user'])
            ->whereHas('property', fn ($q) => $q->where('branch_id', $branchId))
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('search'), function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->where('lease_number', 'like', "%{$search}%")
                      ->orWhereHas('property', fn ($p) => $p->where('title', 'like', "%{$search}%"))
                      ->orWhereHas('client.user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('staff.leases.index', compact('leases'));
    }

    // Show form to create a lease from an approved application
    public function create(Request $request)
    {
        $branchId = Auth::user()->branch_id;
        $applicationId = $request->query('application');

        // Applications that already have a lease should not appear
        $alreadyLeasedIds = Lease::whereNotNull('application_id')
            ->pluck('application_id')
            ->all();

        $application = Application::with(['property', 'client.user'])
            ->where('status', Application::STATUS_APPROVED)
            ->whereNotIn('id', $alreadyLeasedIds)
            ->whereHas('property', fn ($q) => $q->where('branch_id', $branchId))
            ->when($applicationId, fn ($q) => $q->where('id', $applicationId))
            ->first();

        if (!$application) {
            return redirect()->route('staff.applications.index')
                ->with('error', 'No eligible approved application found for lease creation.');
        }

        return view('staff.leases.create', compact('application'));
    }

    // Store new lease and generate initial pending payments
    public function store(Request $request)
    {
        $staff = $this->currentStaff();
        $branchId = Auth::user()->branch_id;

        $data = $request->validate([
            'application_id'   => 'required|exists:applications,id',
            'start_date'       => 'required|date',
            'end_date'         => 'required|date|after:start_date',
            'monthly_rent'     => 'required|numeric|min:0',
            'security_deposit' => 'nullable|numeric|min:0',
            'advance_payment'  => 'nullable|numeric|min:0',
        ]);

        $application = Application::with('property')
            ->where('id', $data['application_id'])
            ->where('status', Application::STATUS_APPROVED)
            ->whereHas('property', fn ($q) => $q->where('branch_id', $branchId))
            ->firstOrFail();

        // Prevent duplicate lease for the same application
        if (Lease::where('application_id', $application->id)->exists()) {
            return back()->with('error', 'A lease already exists for this application.');
        }

        try {
            DB::beginTransaction();

            // Generate unique lease number (e.g. LSE-2026-0001)
            $lastId = (Lease::max('id') ?? 0) + 1;
            $leaseNumber = 'LSE-' . date('Y') . '-' . str_pad($lastId, 4, '0', STR_PAD_LEFT);

            $lease = Lease::create([
                'lease_number'     => $leaseNumber,
                'property_id'      => $application->property_id,
                'owner_id'         => $application->property->owner_id,
                'client_id'        => $application->client_id,
                'staff_id'         => $staff->id,
                'application_id'   => $application->id,
                'start_date'       => $data['start_date'],
                'end_date'         => $data['end_date'],
                'monthly_rent'     => $data['monthly_rent'],
                'security_deposit' => $data['security_deposit'] ?? 0,
                'advance_payment'  => $data['advance_payment'] ?? 0,
                'status'           => Lease::STATUS_PENDING_SIGNATURE,
            ]);

            // Create initial pending payments
            // 1. Advance Payment
            if (($data['advance_payment'] ?? 0) > 0) {
                Payment::create([
                    'lease_id'     => $lease->id,
                    'recorded_by'  => Auth::id(),
                    'amount'       => $data['advance_payment'],
                    'payment_type' => 'advance',
                    'status'       => Payment::STATUS_PENDING,
                    'due_date'     => $data['start_date'],
                ]);
            }

            // 2. Security Deposit
            if (($data['security_deposit'] ?? 0) > 0) {
                Payment::create([
                    'lease_id'     => $lease->id,
                    'recorded_by'  => Auth::id(),
                    'amount'       => $data['security_deposit'],
                    'payment_type' => 'deposit',
                    'status'       => Payment::STATUS_PENDING,
                    'due_date'     => $data['start_date'],
                ]);
            }

            // 3. First Month Rent
            Payment::create([
                'lease_id'     => $lease->id,
                'recorded_by'  => Auth::id(),
                'amount'       => $data['monthly_rent'],
                'payment_type' => 'rent',
                'status'       => Payment::STATUS_PENDING,
                'due_date'     => $data['start_date'],
            ]);

            // Audit Log
            AuditLog::create([
                'actor_id'    => Auth::id(),
                'action'      => 'CREATE_LEASE',
                'entity_type' => 'Lease',
                'entity_id'   => $lease->id,
                'description' => "Created lease {$leaseNumber} for property: {$application->property->title}.",
                'ip_address'  => request()->ip(),
            ]);

            DB::commit();

            return redirect()->route('staff.leases.show', $lease)
                ->with('status', "Lease {$leaseNumber} created and sent for signatures.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to create lease: ' . $e->getMessage());
        }
    }

    // Show single lease details + payment schedule
    public function show(Lease $lease)
    {
        $branchId = Auth::user()->branch_id;

        abort_unless(
            $lease->property && $lease->property->branch_id === $branchId,
            403,
            'This lease belongs to another branch.'
        );

        $lease->load([
            'property.branch',
            'owner.user',
            'client.user',
            'staff.user',
            'application',
            'payments' => fn ($q) => $q->orderBy('due_date'),
        ]);

        return view('staff.leases.show', compact('lease'));
    }
    // Activates the lease
    public function activate(Request $request, Lease $lease)
    {
    $branchId = Auth::user()->branch_id;

    abort_unless(
        $lease->property && $lease->property->branch_id === $branchId,
        403,
        'This lease belongs to another branch.'
    );

    if ($lease->status === Lease::STATUS_ACTIVE) {
        return back()->with('error', 'Lease is already active.');
    }

    if (!$lease->client_signed_at || !$lease->owner_signed_at) {
        return back()->with('error', 'Both client and owner must sign before final approval.');
    }

    DB::transaction(function () use ($lease, $request) {
        $lease->update([
            'status' => Lease::STATUS_ACTIVE,
        ]);

        $lease->property->update([
            'status' => Property::STATUS_RENTED,
        ]);

        AuditLog::create([
            'actor_id'    => Auth::id(),
            'action'      => 'ACTIVATE_LEASE',
            'entity_type' => 'Lease',
            'entity_id'   => $lease->id,
            'description' => "Final approval given. Lease {$lease->lease_number} activated and property marked as rented.",
            'ip_address'  => $request->ip(),
        ]);
    });

    return back()->with('status', 'Lease activated. Property is now Rented and payments are unlocked.');
    }
}