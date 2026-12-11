<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Entity\Owner;
use App\Models\User;
use Illuminate\Http\Request;

class OwnerController extends Controller
{
    // show paginated list with basic search and filters
    public function index(Request $request)
    {
        $owners = Owner::query()
            ->with('user')
             // owners have no name of their own, so search the linked user's name, email and phone
            ->when($request->input('search'), function ($query, $search) {
                $query->whereHas('user', function ($u) use ($search) {
                    $u->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            // filter by account status (stored on the users table, not owners)
            ->when($request->input('status'), fn ($q, $status) =>
                $q->whereHas('user', fn ($u) => $u->where('status', $status)))
            // sort alphabetically by the linked user's name
            ->orderBy(User::select('name')->whereColumn('users.id', 'owners.user_id'))
            ->paginate(10)
            ->withQueryString();

        return view('receptionist.owners.index', compact('owners'));
    }
}