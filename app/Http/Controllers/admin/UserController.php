<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRoles;
use App\Http\Controllers\Controller;
use App\Models\Entity\Admin;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Branch;
use App\Models\Entity\BranchManager;
use App\Models\Entity\Client;
use App\Models\Entity\Owner;
use App\Models\Entity\Receptionist;
use App\Models\Entity\Staff;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    // The Super Admin ID cannot be demoted, suspended, or deleted.
    private const SUPER_ADMIN_ID = 1;

    public function index(Request $request)
    {
        $search = $request->input('search');
        $roleFilter = $request->input('role');
        $branchFilter = $request->input('branch_id');

        $pendingRequestsCount = User::where('admin_request_status', 'pending')
            ->where('id', '!=', auth()->id())
            ->count();

        $users = User::query()
            ->with(['admin', 'branchManager', 'staffProfile', 'receptionist'])
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($roleFilter, function ($query, $roleFilter) {
                return $query->where('role', $roleFilter);
            })
            ->when($branchFilter, function ($query, $branchId) {
                $query->where('branch_id', $branchId);
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $branches = Branch::orderBy('name')->get();

        return view('admin.users.index', compact('users', 'pendingRequestsCount', 'search', 'roleFilter', 'branchFilter', 'branches'));
    }

    // Show a specific user's profile and employment history
    public function show(User $user)
    {
        // Load all possible profile relationships
        $user->load(['admin', 'branchManager', 'staffProfile', 'receptionist']);

        // Fetch the audit logs related to this user's role creation and changes
        $roleHistory = AuditLog::where('entity_id', $user->id)
            ->where('entity_type', 'User')
            ->whereIn('action', ['CREATE_USER', 'CHANGE_ROLE'])
            ->latest()
            ->get();

        return view('admin.users.show', compact('user', 'roleHistory'));
    }

    public function requests()
    {
        $pendingRequests = User::where('admin_request_status', 'pending')
            ->where('id', '!=', auth()->id())
            ->latest()
            ->get();

        return view('admin.users.requests', compact('pendingRequests'));
    }

    public function create()
    {
        $roles = [
            UserRoles::STAFF,
            UserRoles::RECEPTIONIST,
            UserRoles::BRANCH_MANAGER,
            UserRoles::CLIENT,
            UserRoles::PROPERTY_OWNER,
            UserRoles::ADMIN,
        ];

        $branches = Branch::orderBy('name')->get();

        return view('admin.users.create', compact('roles', 'branches'));
    }

    public function store(Request $request)
    {
        $isStaffRole = in_array($request->role, ['staff', 'receptionist', 'branch_manager']);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:staff,receptionist,branch_manager,client,property_owner,admin'],
            'branch_id' => [$isStaffRole ? 'required' : 'nullable', 'exists:branches,id'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => UserRoles::from($data['role']),
            'branch_id' => $data['branch_id'] ?? null,
            'status' => 'active',
            'mfa_enabled' => true,
            'email_verified_at' => now(),
        ]);

        // Create the initial profile record
        $this->createRoleProfile($user);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'CREATE_USER',
            'entity_type' => 'User',
            'entity_id' => $user->id,
            'description' => "Created new user: {$user->name} ({$user->role->label()}).",
            'details' => [
                'role' => $user->role->value,
                'branch_id' => $user->branch_id,
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $this->notifyUsers(
            [$user],
            'Account created',
            'An account has been created for you. You can now sign in to Housing 4 Raajje.',
            'account_created'
        );

        return redirect()->route('admin.users.index')
            ->with('status', "{$user->name} has been created as a ".$user->role->label().'.');
    }

    public function edit(User $user)
    {
        $roles = [
            UserRoles::STAFF,
            UserRoles::RECEPTIONIST,
            UserRoles::BRANCH_MANAGER,
            UserRoles::CLIENT,
            UserRoles::PROPERTY_OWNER,
            UserRoles::ADMIN,
        ];
        $branches = Branch::orderBy('name')->get();

        return view('admin.users.edit', compact('user', 'roles', 'branches'));
    }

    public function update(Request $request, User $user)
    {
        // Super Admin protections
        if ($user->id === self::SUPER_ADMIN_ID && $request->role !== 'admin') {
            return back()->withErrors(['role' => 'The Super Admin cannot be demoted.']);
        }

        if (
            $user->role === UserRoles::ADMIN
            && $user->id !== auth()->id()
            && $request->role !== 'admin'
            && auth()->id() !== self::SUPER_ADMIN_ID
        ) {
            return back()->withErrors(['role' => 'You cannot demote another admin.']);
        }

        $isStaffRole = in_array($request->role, ['staff', 'receptionist', 'branch_manager']);
        $oldRole = $user->role->label();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,'.$user->id],
            'role' => ['required', 'in:staff,receptionist,branch_manager,client,property_owner,admin'],
            'branch_id' => [$isStaffRole ? 'required' : 'nullable', 'exists:branches,id'],
        ]);

        $newRole = UserRoles::from($data['role']);
        $roleChanged = $user->role !== $newRole;

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $newRole,
            'branch_id' => $data['branch_id'] ?? null,
        ]);

        // If role changed, remove old profile and ensure the new profile exists
        if ($roleChanged) {
            // Remove the old profile record from the previous role's table
            $this->removeRoleProfile($user, $oldRole);

            // Ensure the new profile exists
            $this->createRoleProfile($user);

            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'CHANGE_ROLE',
                'entity_type' => 'User',
                'entity_id' => $user->id,
                'description' => "Changed role of {$user->name} from {$oldRole} to {$user->role->label()}.",
                'details' => [
                    'old_role' => $oldRole,
                    'new_role' => $user->role->value,
                    'branch_id' => $user->branch_id,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        }

        // Audit Log: General Update
        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'UPDATE_USER',
            'entity_type' => 'User',
            'entity_id' => $user->id,
            'description' => "Updated details for {$user->name}.",
            'details' => [
                'name' => $user->name,
                'email' => $user->email,
                'branch_id' => $user->branch_id,
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $this->notifyUsers(
            [$user],
            'Account details updated',
            'An administrator updated your account details or role.',
            'account_updated'
        );

        // If admin demoted THEMSELVES, force logout
        if ($user->id === auth()->id() && $roleChanged) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('status', 'Your role has been changed. Please log in again.');
        }

        return redirect()->route('admin.users.index')
            ->with('status', "{$user->name}'s details have been updated.");
    }

    public function suspend(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'You cannot suspend your own account.']);
        }

        if ($user->id === self::SUPER_ADMIN_ID) {
            return back()->withErrors(['user' => 'The Super Admin cannot be suspended.']);
        }

        if ($user->role === UserRoles::ADMIN) {
            return back()->withErrors(['user' => 'You cannot suspend another admin.']);
        }

        $user->update([
            'status' => 'suspended',
            'admin_request_type' => null,
            'admin_request_note' => null,
            'admin_request_status' => null,
        ]);

        // If they were a Branch Manager, free up their branch
        if ($user->role === UserRoles::BRANCH_MANAGER) {
            Branch::where('manager_id', $user->id)->update(['manager_id' => null]);
            $user->update(['branch_id' => null]);
        }

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'SUSPEND_USER',
            'entity_type' => 'User',
            'entity_id' => $user->id,
            'description' => "Suspended user {$user->name} ({$user->email}).",
            'details' => [
                'role' => $user->role->value,
                'status' => 'suspended',
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return back()->with('status', "{$user->name} has been suspended.");
    }

    public function reactivate(User $user)
    {
        $user->update(['status' => 'active']);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'REACTIVATE_USER',
            'entity_type' => 'User',
            'entity_id' => $user->id,
            'description' => "Reactivated user {$user->name}.",
            'details' => [
                'role' => $user->role->value,
                'status' => 'active',
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $this->notifyUsers(
            [$user],
            'Account reactivated',
            'Your Housing 4 Raajje account has been reactivated.',
            'account_reactivated'
        );

        return back()->with('status', "{$user->name} has been reactivated.");
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }

        if ($user->id === self::SUPER_ADMIN_ID) {
            return back()->withErrors(['user' => 'The Super Admin cannot be deleted.']);
        }

        if ($user->role === UserRoles::ADMIN) {
            return back()->withErrors(['user' => 'You cannot delete an admin account.']);
        }

        $name = $user->name;

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'DELETE_USER',
            'entity_type' => 'User',
            'entity_id' => $user->id,
            'description' => "Deleted user {$name} ({$user->email}).",
            'details' => [
                'role' => $user->role->value,
                'email' => $user->email,
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $user->delete();

        return back()->with('status', "{$name} has been permanently deleted.");
    }

    public function approveRequest(User $user)
    {
        if ($user->admin_request_status !== 'pending') {
            return back()->withErrors(['request' => 'This request is no longer pending.']);
        }

        $actionType = $user->admin_request_type;

        if ($actionType === 'password_change') {
            $user->update([
                'password' => $user->admin_request_note,
                'admin_request_type' => null,
                'admin_request_note' => null,
                'admin_request_status' => null,
            ]);
        }

        if ($actionType === 'email_change') {
            $user->update([
                'email' => $user->admin_request_note,
                'email_verified_at' => now(),
                'admin_request_type' => null,
                'admin_request_note' => null,
                'admin_request_status' => null,
            ]);
        }

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'APPROVE_REQUEST',
            'entity_type' => 'User',
            'entity_id' => $user->id,
            'description' => 'Approved '.str_replace('_', ' ', $actionType)." for {$user->name}.",
            'details' => [
                'request_type' => $actionType,
                'new_value' => $user->admin_request_note,
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $this->notifyUsers(
            [$user],
            'Account request approved',
            'Your requested account change has been approved.',
            'account_request_approved'
        );

        return back()->with('status', "Request for {$user->name} approved.");
    }

    public function rejectRequest(User $user)
    {
        $actionType = $user->admin_request_type;

        $user->update([
            'admin_request_type' => null,
            'admin_request_note' => null,
            'admin_request_status' => null,
        ]);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'REJECT_REQUEST',
            'entity_type' => 'User',
            'entity_id' => $user->id,
            'description' => 'Rejected '.str_replace('_', ' ', $actionType)." for {$user->name}.",
            'details' => [
                'request_type' => $actionType,
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $this->notifyUsers(
            [$user],
            'Account request declined',
            'Your requested account change was not approved.',
            'account_request_rejected'
        );

        return back()->with('status', "Request for {$user->name} rejected.");
    }

    /**
     * Helper: Ensure the profile record exists for the user's current role.
     * Reuses the existing record if they had this role before.
     */
    private function createRoleProfile(User $user): void
    {
        match ($user->role) {
            UserRoles::ADMIN => Admin::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'employee_number' => $this->generateEmployeeId(Admin::class, 'ADM'),
                    'appointed_at' => now(),
                    'employment_status' => 'active',
                ]
            ),
            UserRoles::BRANCH_MANAGER => BranchManager::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'employee_number' => $this->generateEmployeeId(BranchManager::class, 'BM'),
                    'appointed_at' => now(),
                    'employment_status' => 'active',
                ]
            ),
            UserRoles::STAFF => Staff::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'employee_number' => $this->generateEmployeeId(Staff::class, 'STF'),
                    'hired_at' => now(),
                    'employment_status' => 'active',
                ]
            ),
            UserRoles::RECEPTIONIST => Receptionist::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'employee_number' => $this->generateEmployeeId(Receptionist::class, 'REC'),
                    'hired_at' => now(),
                    'employment_status' => 'active',
                ]
            ),
            UserRoles::CLIENT => Client::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'full_name' => $user->name,
                ]
            ),
            UserRoles::PROPERTY_OWNER => Owner::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'national_id' => null,
                    'bank_account' => null,
                    'address' => null,
                ]
            ),
            default => null,
        };
    }

    /**
     * Helper: Generate the next available employee ID.
     */
    private function generateEmployeeId(string $model, string $prefix): string
    {
        $existingIds = $model::pluck('employee_number')->toArray();
        $counter = 1;

        while (in_array($prefix.str_pad($counter, 3, '0', STR_PAD_LEFT), $existingIds)) {
            $counter++;
        }

        return $prefix.str_pad($counter, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Helper: Remove the profile record for the user's previous role.
     * Called when a user changes roles to avoid orphaned records.
     */
    private function removeRoleProfile(User $user, string $oldRole): void
    {
        match ($oldRole) {
            UserRoles::STAFF => Staff::where('user_id', $user->id)->delete(),
            UserRoles::RECEPTIONIST => Receptionist::where('user_id', $user->id)->delete(),
            UserRoles::BRANCH_MANAGER => BranchManager::where('user_id', $user->id)->delete(),
            UserRoles::ADMIN => Admin::where('user_id', $user->id)->delete(),
            UserRoles::CLIENT => Client::where('user_id', $user->id)->delete(),
            UserRoles::PROPERTY_OWNER => Owner::where('user_id', $user->id)->delete(),
            default => null,
        };
    }
}
