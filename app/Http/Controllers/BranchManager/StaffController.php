<?php

namespace App\Http\Controllers\BranchManager;

use App\Enums\UserRoles;
use App\Http\Controllers\Controller;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Receptionist;
use App\Models\Entity\Staff;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $branchId = Auth::user()->branch_id;

        if (! $branchId) {
            abort(403, 'You are not assigned to a branch.');
        }

        $search = $request->input('search');
        $roleFilter = $request->input('role');

        $staff = User::query()
            ->with(['staffProfile', 'receptionist'])
            ->where('branch_id', $branchId)
            ->whereIn('role', [UserRoles::STAFF, UserRoles::RECEPTIONIST])
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($roleFilter, function ($query, $roleFilter) {
                return $query->where('role', $roleFilter);
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('branch-manager.staff.index', compact('staff', 'search', 'roleFilter'));
    }

    public function show(User $staff)
    {
        if ($staff->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized action. This staff member is not in your branch.');
        }

        if (! in_array($staff->role, [UserRoles::STAFF, UserRoles::RECEPTIONIST])) {
            abort(403, 'This user is not a staff member.');
        }

        $staff->load(['staffProfile', 'receptionist']);

        $viewingsCount = 0;
        $leasesCount = 0;
        $applicationsReviewed = 0;

        return view('branch-manager.staff.show', compact(
            'staff', 'viewingsCount', 'leasesCount', 'applicationsReviewed'
        ));
    }

    public function create()
    {
        return view('branch-manager.staff.create');
    }

    public function store(Request $request)
    {
        $branchId = Auth::user()->branch_id;

        if (! $branchId) {
            abort(403, 'You are not assigned to a branch.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:staff,receptionist'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => UserRoles::from($data['role']),
            'branch_id' => $branchId,
            'status' => 'active',
            'mfa_enabled' => true,
            'email_verified_at' => now(),
        ]);

        if ($user->role === UserRoles::STAFF) {
            Staff::create([
                'user_id' => $user->id,
                'employee_number' => $this->generateEmployeeId(Staff::class, 'STF'),
                'hired_at' => now(),
                'employment_status' => 'active',
            ]);
        } else {
            Receptionist::create([
                'user_id' => $user->id,
                'employee_number' => $this->generateEmployeeId(Receptionist::class, 'REC'),
                'hired_at' => now(),
                'employment_status' => 'active',
            ]);
        }

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'CREATE_STAFF',
            'entity_type' => 'User',
            'entity_id' => $user->id,
            'description' => "Created new {$user->role->label()}: {$user->name}.",
            'details' => [
                'role' => $user->role->value,
                'branch_id' => $user->branch_id,
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $this->notifyUsers(
            [$user],
            'Branch account created',
            "Your {$user->role->label()} account for this branch is ready to use.",
            'staff_account_created'
        );

        return redirect()->route('branch-manager.staff.index')
            ->with('status', "{$user->name} has been added to your branch.");
    }

    public function edit(User $staff)
    {
        if ($staff->branch_id !== Auth::user()->branch_id || ! in_array($staff->role, [UserRoles::STAFF, UserRoles::RECEPTIONIST])) {
            abort(403, 'Unauthorized action.');
        }

        return view('branch-manager.staff.edit', compact('staff'));
    }

    public function update(Request $request, User $staff)
    {
        if ($staff->branch_id !== Auth::user()->branch_id || ! in_array($staff->role, [UserRoles::STAFF, UserRoles::RECEPTIONIST])) {
            abort(403, 'Unauthorized action.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,'.$staff->id],
            'role' => ['required', 'in:staff,receptionist'],
        ]);

        $newRole = UserRoles::from($data['role']);
        $roleChanged = $staff->role !== $newRole;
        $oldRole = $staff->role->label();

        $staff->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $newRole,
        ]);

        if ($roleChanged) {
            // Remove the old profile record from the previous role's table
            if ($oldRole === 'Staff') {
                Staff::where('user_id', $staff->id)->delete();
            } elseif ($oldRole === 'Receptionist') {
                Receptionist::where('user_id', $staff->id)->delete();
            }

            if ($newRole === UserRoles::STAFF) {
                if (! Staff::where('user_id', $staff->id)->exists()) {
                    Staff::create([
                        'user_id' => $staff->id,
                        'employee_number' => $this->generateEmployeeId(Staff::class, 'STF'),
                        'hired_at' => now(),
                        'employment_status' => 'active',
                    ]);
                }
            } elseif ($newRole === UserRoles::RECEPTIONIST) {
                if (! Receptionist::where('user_id', $staff->id)->exists()) {
                    Receptionist::create([
                        'user_id' => $staff->id,
                        'employee_number' => $this->generateEmployeeId(Receptionist::class, 'REC'),
                        'hired_at' => now(),
                        'employment_status' => 'active',
                    ]);
                }
            }

            // Audit Log: Role Change (special action)
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'CHANGE_STAFF_ROLE',
                'entity_type' => 'User',
                'entity_id' => $staff->id,
                'description' => "Changed role of {$staff->name} from {$oldRole} to {$newRole->label()}.",
                'details' => [
                    'old_role' => $staff->getOriginal('role') instanceof UserRoles ? $staff->getOriginal('role')->value : $oldRole,
                    'new_role' => $newRole->value,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        }

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'UPDATE_STAFF',
            'entity_type' => 'User',
            'entity_id' => $staff->id,
            'description' => "Updated details for {$staff->name}.",
            'details' => [
                'name' => $staff->name,
                'email' => $staff->email,
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $this->notifyUsers(
            [$staff],
            'Branch account updated',
            'Your account details or role were updated by your branch manager.',
            'staff_account_updated'
        );

        return redirect()->route('branch-manager.staff.index')
            ->with('status', "{$staff->name}'s details have been updated.");
    }

    public function suspend(User $staff)
    {
        if ($staff->branch_id !== Auth::user()->branch_id || ! in_array($staff->role, [UserRoles::STAFF, UserRoles::RECEPTIONIST])) {
            abort(403, 'Unauthorized action.');
        }

        $staff->update(['status' => 'suspended']);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'SUSPEND_STAFF',
            'entity_type' => 'User',
            'entity_id' => $staff->id,
            'description' => "Suspended staff member {$staff->name}.",
            'details' => [
                'name' => $staff->name,
                'role' => $staff->role->value,
                'status' => 'suspended',
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return back()->with('status', "{$staff->name} has been suspended.");
    }

    public function reactivate(User $staff)
    {
        if ($staff->branch_id !== Auth::user()->branch_id || ! in_array($staff->role, [UserRoles::STAFF, UserRoles::RECEPTIONIST])) {
            abort(403, 'Unauthorized action.');
        }

        $staff->update(['status' => 'active']);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'REACTIVATE_STAFF',
            'entity_type' => 'User',
            'entity_id' => $staff->id,
            'description' => "Reactivated staff member {$staff->name}.",
            'details' => [
                'name' => $staff->name,
                'role' => $staff->role->value,
                'status' => 'active',
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $this->notifyUsers(
            [$staff],
            'Account reactivated',
            'Your branch account has been reactivated.',
            'staff_account_reactivated'
        );

        return back()->with('status', "{$staff->name} has been reactivated.");
    }

    private function generateEmployeeId(string $model, string $prefix): string
    {
        $existingIds = $model::pluck('employee_number')->toArray();
        $counter = 1;

        while (in_array($prefix.str_pad($counter, 3, '0', STR_PAD_LEFT), $existingIds)) {
            $counter++;
        }

        return $prefix.str_pad($counter, 3, '0', STR_PAD_LEFT);
    }
}
