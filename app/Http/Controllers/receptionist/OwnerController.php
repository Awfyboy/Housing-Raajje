<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Owner;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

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
            ->when($request->input('status'), fn ($q, $status) => $q->whereHas('user', fn ($u) => $u->where('status', $status)))
            // sort alphabetically by the linked user's name
            ->orderBy(User::select('name')->whereColumn('users.id', 'owners.user_id'))
            ->paginate(10)
            ->withQueryString();

        return view('receptionist.owners.index', compact('owners'));
    }

    // show a read only profile of a single owner
    public function show(Owner $owner)
    {
        // load the linked user too, so the view can show name, email, phone and status
        $owner->load('user');

        return view('receptionist.owners.show', compact('owner'));
    }

    // show the form for updating owner contact details
    public function edit(Owner $owner)
    {
        $owner->load('user');

        return view('receptionist.owners.edit', compact('owner'));
    }

    // save the updated owner contact details
    public function update(Request $request, Owner $owner)
    {
        $user = $owner->user;

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'phone' => ['nullable', 'string', 'max:20'],
            'national_id' => ['nullable', 'string', 'max:255', 'regex:/^A[0-9]{6}$/'],
            'verified_phone' => ['nullable', 'in:0,1'],
            'bank_account' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);

        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $owner->national_id = $data['national_id'] ?? null;
        $owner->verified_phone = $data['verified_phone'] ?? null;
        $owner->bank_account = $data['bank_account'] ?? null;
        $owner->address = $data['address'] ?? null;

        if (! $user->isDirty() && ! $owner->isDirty()) {
            return redirect()->route('receptionist.owners.show', $owner)
                ->with('status', 'No changes were made.');
        }

        $changedFields = collect(array_merge(array_keys($user->getDirty()), array_keys($owner->getDirty())))
            ->unique()
            ->map(fn ($field) => str_replace('_', ' ', $field))
            ->implode(', ');

        DB::transaction(function () use ($user, $owner, $changedFields) {
            $user->save();
            $owner->save();

            // audit log: owner contact updated
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'UPDATE_OWNER_CONTACT',
                'entity_type' => 'Owner',
                'entity_id' => $owner->id,
                'description' => "Updated contact details for owner {$user->name} (changed: {$changedFields}).",
                'ip_address' => request()->ip(),
            ]);
        });

        $this->notifyUsers(
            [$user],
            'Owner profile updated',
            'A receptionist updated your account or contact details.',
            'owner_profile_updated'
        );

        return redirect()->route('receptionist.owners.show', $owner)
            ->with('status', "{$user->name}'s details have been updated.");
    }
}
