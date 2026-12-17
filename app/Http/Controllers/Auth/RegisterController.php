<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRoles;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Entity\AuditLog;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        User::whereNull('email_verified_at')
            ->where('created_at', '<', now()->subMinutes(10))
            ->delete();

        // Base rules (apply to everyone)
        $rules = [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'role'     => ['required', Rule::in(['client', 'property_owner'])],
        ];

        // Role-specific optional rules — only applied for the selected role
        if ($request->input('role') === 'client') {
            $rules += [
                'gender'             => ['nullable', 'in:male,female,other'],
                'date_of_birth'      => ['nullable', 'date', 'before:today'],
                'phone'              => ['nullable', 'string', 'max:20'],
                'maximum_rent'       => ['nullable', 'numeric', 'min:0'],
                'preferred_location' => ['nullable', 'string', 'max:255'],
                'preferred_rooms'    => ['nullable', 'integer', 'min:1'],
                'preferred_lease'    => ['nullable', 'integer', 'min:1'],
            ];
        } elseif ($request->input('role') === 'property_owner') {
            $rules += [
                // National ID: 'A' followed by exactly 6 digits — e.g. A123456
                'national_id'  => ['nullable', 'string', 'regex:/^A\d{6}$/'],
                // Bank account: 'BML-' followed by exactly 9 digits — e.g. BML-123456789
                'bank_account' => ['nullable', 'string', 'regex:/^BML-\d{9}$/'],
                'address'      => ['nullable', 'string', 'max:1000'],
            ];
        }
        $data = $request->validate($rules);

        $role = $data['role'] === 'property_owner'
            ? UserRoles::PROPERTY_OWNER
            : UserRoles::CLIENT;

        // External users (Client, Owner) = false
        // Internal users (Admin, Manager, Staff, Receptionist) = true
        $isExternalUser = in_array($role, [
            UserRoles::CLIENT,
            UserRoles::PROPERTY_OWNER,
        ]);

        $user = User::create([
            'name'        => $data['name'],
            'email'       => $data['email'],
            'password'    => $data['password'],
            'role'        => $role,
            'mfa_enabled' => ! $isExternalUser,
        ]);

        // Create corresponding profile record with the submitted optional fields
        if ($role === UserRoles::PROPERTY_OWNER) {
            $user->ownerProfile()->create([
                'national_id'    => $data['national_id'] ?? null,
                'bank_account'   => $data['bank_account'] ?? null,
                'address'        => $data['address'] ?? null,
                'verified_phone' => false,
            ]);
        } elseif ($role === UserRoles::CLIENT) {
            $user->clientProfile()->create([
                'full_name'          => $user->name,
                'gender'             => $data['gender'] ?? null,
                'date_of_birth'      => $data['date_of_birth'] ?? null,
                'phone'              => $data['phone'] ?? null,
                'maximum_rent'       => $data['maximum_rent'] ?? null,
                'preferred_location' => $data['preferred_location'] ?? null,
                'preferred_rooms'    => $data['preferred_rooms'] ?? null,
                'preferred_lease'    => $data['preferred_lease'] ?? null,
            ]);
        }

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        // Audit Log: Public Registration
        AuditLog::create([
            'actor_id'    => $user->id,
            'action'      => 'REGISTER',
            'entity_type' => 'User',
            'entity_id'   => $user->id,
            'description' => "{$user->name} registered as a {$user->role->label()}.",
            'ip_address'  => request()->ip(),
        ]);

        return redirect()->route('verification.notice');
    }

    public function resendVerification(Request $request)
    {
        $key = 'resend-verification|' . $request->user()->id;

        if (RateLimiter::tooManyAttempts($key, 2)) {
            $seconds = RateLimiter::availableIn($key);

            return back()->withErrors([
                'resend' => "Please wait {$seconds} seconds before requesting another email.",
            ]);
        }

        RateLimiter::hit($key, 60);
        $request->user()->sendEmailVerificationNotification();

        return back()->with('message', 'A fresh verification link has been sent to your email.');
    }
}