<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Entity\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $clients = Client::query()
            ->with('user')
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

        $activeLeases = DB::table('leases')
            ->join('properties', 'leases.property_id', '=', 'properties.id')
            ->whereIn('leases.client_id', $clientIds)
            ->where('leases.status', 'active')
            ->select(
                'leases.client_id',
                'leases.lease_number',
                'leases.monthly_rent',
                'properties.title as property_title'
            )
            ->get()
            ->keyBy('client_id');

        $applicationCounts = DB::table('applications')
            ->whereIn('client_id', $clientIds)
            ->select('client_id', DB::raw('count(*) as total'))
            ->groupBy('client_id')
            ->pluck('total', 'client_id');

        foreach ($clients as $client) {
            $client->activeLease     = $activeLeases[$client->id] ?? null;
            $client->applicationCount = $applicationCounts[$client->id] ?? 0;
        }

        return view('staff.clients.index', compact('clients'));
    }

    public function show(Client $client)
    {
        $client->load('user');

        $applications = DB::table('applications')
            ->join('properties', 'applications.property_id', '=', 'properties.id')
            ->where('applications.client_id', $client->id)
            ->select(
                'applications.id',
                'applications.status',
                'applications.submitted_at',
                'properties.title as property_title',
                'properties.address as property_address'
            )
            ->orderByDesc('applications.submitted_at')
            ->get();

        $leases = DB::table('leases')
            ->join('properties', 'leases.property_id', '=', 'properties.id')
            ->where('leases.client_id', $client->id)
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
}