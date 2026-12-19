<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Entity\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $branchId       = Auth::user()->branch_id;
        $branchLocation = $this->resolveBranchLocation($branchId);
        $branchClientIds = $this->branchClientIds($branchId);

        $clients = Client::query()
            ->with('user')
            ->where(function ($q) use ($branchLocation, $branchClientIds) {
                if ($branchLocation) {
                    $q->where('preferred_location', $branchLocation);
                }
                if (!empty($branchClientIds)) {
                    $q->orWhereIn('id', $branchClientIds);
                }
                // Safety: if staff has no branch or nothing matched, prevent leaking all clients
                if (!$branchLocation && empty($branchClientIds)) {
                    $q->whereRaw('1 = 0');
                }
            })
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhereHas('user', fn ($u) => $u
                          ->where('email', 'like', "%{$search}%")
                          ->orWhere('phone', 'like', "%{$search}%"));
                });
            })
            ->when($request->input('status'), fn ($q, $status) =>
                $q->whereHas('user', fn ($u) => $u->where('status', $status))
            )
            ->orderBy('full_name')
            ->paginate(10)
            ->withQueryString();

        //Attach active lease property and application count 
        $clientIds = $clients->pluck('id');

        // Active leases for these clients 
        $activeLeases = DB::table('leases')
            ->join('properties', 'leases.property_id', '=', 'properties.id')
            ->whereIn('leases.client_id', $clientIds)
            ->where('leases.status', 'active')
            ->where('properties.branch_id', $branchId)
            ->select(
                'leases.client_id',
                'leases.lease_number',
                'leases.monthly_rent',
                'properties.title as property_title'
            )
            ->get()
            ->keyBy('client_id');

        // Count applications made by these clients for properties in this branch
        $applicationCounts = DB::table('applications')
            ->join('properties', 'applications.property_id', '=', 'properties.id')
            ->whereIn('applications.client_id', $clientIds)
            ->where('properties.branch_id', $branchId)
            ->select('applications.client_id', DB::raw('count(*) as total'))
            ->groupBy('applications.client_id')
            ->pluck('total', 'client_id');

        foreach ($clients as $client) {
            $client->activeLease      = $activeLeases[$client->id] ?? null;
            $client->applicationCount = $applicationCounts[$client->id] ?? 0;
        }

        return view('staff.clients.index', compact('clients'));
    }

    public function show(Client $client)
    {
        $branchId = Auth::user()->branch_id;

        $client->load('user');

        // Applications for this client on properties belonging to staff's branch
        $applications = DB::table('applications')
            ->join('properties', 'applications.property_id', '=', 'properties.id')
            ->where('applications.client_id', $client->id)
            ->where('properties.branch_id', $branchId)
            ->select(
                'applications.id',
                'applications.status',
                'applications.submitted_at',
                'properties.title as property_title',
                'properties.address as property_address'
            )
            ->orderByDesc('applications.submitted_at')
            ->get();

        // Leases for this client on properties belonging to staff's branch
        $leases = DB::table('leases')
            ->join('properties', 'leases.property_id', '=', 'properties.id')
            ->where('leases.client_id', $client->id)
            ->where('properties.branch_id', $branchId)
            ->select(
                'leases.id',
                'leases.lease_number',
                'leases.status',
                'leases.start_date',
                'leases.end_date',
                'leases.monthly_rent',
                'properties.title as property_title'
            )
            ->orderByDesc('leases.created_at')
            ->get();

        return view('staff.clients.show', compact('client', 'applications', 'leases'));
    }

    //Map branch's stored location slug ('male', 'hulhumale', 'villingili') to the display name used in clients.preferred_location.
    private function resolveBranchLocation(?int $branchId): ?string
    {
        if (!$branchId) {
            return null;
        }

        $slug = DB::table('branches')->where('id', $branchId)->value('location');

        return match (strtolower((string) $slug)) {
            'male'      => 'Malé',
            'hulhumale' => 'Hulhumalé',
            'villingili' => 'Villingili',
            default     => null,
        };
    }

    //Client IDs that already have an application or lease on any property in this branch.
    private function branchClientIds(?int $branchId): array
    {
        if (!$branchId) {
            return [];
        }

        $appClientIds = DB::table('applications')
            ->join('properties', 'applications.property_id', '=', 'properties.id')
            ->where('properties.branch_id', $branchId)
            ->pluck('applications.client_id');

        $leaseClientIds = DB::table('leases')
            ->join('properties', 'leases.property_id', '=', 'properties.id')
            ->where('properties.branch_id', $branchId)
            ->pluck('leases.client_id');

        return $appClientIds->merge($leaseClientIds)->unique()->values()->all();
    }
}