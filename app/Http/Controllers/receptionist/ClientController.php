<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Entity\Client;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $clients = Client::query()
            // eager load the user so view can show email and status without extra queries
            ->with('user')
            // search the client's name, phone and linked user's email and phone
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhereHas('user', fn ($u) => $u
                          ->where('email', 'like', "%{$search}%")
                          ->orWhere('phone', 'like', "%{$search}%"));
                         
                });
            })
            // filter by account status (stored on users table not clients)
            ->when($request->input('status'), fn ($q, $status) =>
                $q->whereHas('user', fn ($u) => $u->where('status', $status)))
            ->orderBy('full_name')
            ->paginate(10)
            ->withQueryString();
        
        return view('receptionist.clients.index', compact('clients'));
    }
    // show a read only profile of a single client
    public function show(Client $client)
    {
        // route model binding finds the client from the {client} id in the url
        $client->load('user'); 

        return view('receptionist.clients.show', compact('client'));
    }
}