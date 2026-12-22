<?php

namespace App\Http\Controllers\Receptionist;

use App\Enums\BranchLocations;
use App\Http\Controllers\Controller;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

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
            ->when($request->input('status'), fn ($q, $status) => $q->whereHas('user', fn ($u) => $u->where('status', $status)))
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

    // show the form for updating client contact details
    public function edit(Client $client)
    {
        // load the linked user, so the form shows the current email and phone
        $client->load('user');

        $locations = BranchLocations::cases();

        return view('receptionist.clients.edit', compact('client', 'locations'));
    }

    // save the updated client contact details
    public function update(Request $request, Client $client)
    {
        $user = $client->user;

        // validate form
        $data = $request->validate([
            // email must be unique, ignoring this client's own user row
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            // password is optional, if filled in, it must be confirmed and at least 8 characters
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'phone' => ['nullable', 'string', 'max:20'],
            'gender' => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'maximum_rent' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'preferred_location' => ['nullable', Rule::enum(BranchLocations::class)],
            'preferred_rooms' => ['nullable', 'integer', 'min:1', 'max:255'],
            'preferred_lease' => ['nullable', 'integer', 'min:1', 'max:65535'],
        ]);
        // set the new rules on the models (nothing saved to db yet)
        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;

        // only change password if new one was typed in
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $client->fill([
            'phone' => $data['phone'] ?? null,
            'gender' => $data['gender'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'maximum_rent' => $data['maximum_rent'] ?? null,
            'preferred_location' => $data['preferred_location'] ?? null,
            'preferred_rooms' => $data['preferred_rooms'] ?? null,
            'preferred_lease' => $data['preferred_lease'] ?? null,
        ]);

        // nothing actually changed so skip saving (and skip audit log)
        if (! $user->isDirty() && ! $client->isDirty()) {
            return redirect()->route('receptionist.clients.show', $client)
                ->with('status', 'No changes were made.');
        }

        // work out which fields changed, only field names are kept
        $changedFields = collect(array_merge(array_keys($user->getDirty()), array_keys($client->getDirty())))
            ->unique()
            ->map(fn ($field) => str_replace('_', ' ', $field))
            ->implode(', ');

        // save both together so we never end up with only one of them updated
        DB::transaction(function () use ($user, $client, $changedFields) {
            $user->save();
            $client->save();

            // audit log: client contact updated
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'UPDATE_CLIENT_CONTACT',
                'entity_type' => 'Client',
                'entity_id' => $client->id,
                'description' => "Updated contact details for client {$client->full_name} (changed: {$changedFields}).",
                'ip_address' => request()->ip(),
            ]);
        });

        $this->notifyUsers(
            [$user],
            'Client profile updated',
            'A receptionist updated your account or contact details.',
            'client_profile_updated'
        );

        return redirect()->route('receptionist.clients.show', $client)
            ->with('status', "{$client->full_name}'s details have been updated.");
    }
}
