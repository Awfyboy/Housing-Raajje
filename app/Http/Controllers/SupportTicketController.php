<?php

namespace App\Http\Controllers;

use App\Enums\UserRoles;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Branch;
use App\Models\Entity\Property;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function index(): View
    {
        $user = request()->user();
        Gate::authorize('viewAny', SupportTicket::class);

        $tickets = $this->visibleTickets($user)
            ->with(['user:id,name', 'branch:id,name', 'assignee:id,name'])
            ->latest('updated_at')
            ->latest('id')
            ->paginate(15);

        return view('support-tickets.index', [
            'tickets' => $tickets,
            'layout' => $this->layoutFor($user),
            'routePrefix' => $this->routePrefixFor($user),
            'isCustomer' => in_array($user->role, [UserRoles::CLIENT, UserRoles::PROPERTY_OWNER], true),
        ]);
    }

    public function create(): View
    {
        $user = request()->user();
        Gate::authorize('create', SupportTicket::class);

        $properties = Property::query()
            ->with('branch:id,name')
            ->when(
                $user->role === UserRoles::PROPERTY_OWNER,
                fn (Builder $query) => $query->whereHas('owner', fn (Builder $ownerQuery) => $ownerQuery->where('user_id', $user->id)),
            )
            ->orderBy('title')
            ->get(['id', 'owner_id', 'branch_id', 'title']);

        return view('support-tickets.create', [
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'properties' => $properties,
            'layout' => $this->layoutFor($user),
            'routePrefix' => $this->routePrefixFor($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('create', SupportTicket::class);

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(SupportTicket::CATEGORIES)],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')],
            'property_id' => ['nullable', 'integer', Rule::exists('properties', 'id')],
            'priority' => ['required', Rule::in([
                SupportTicket::PRIORITY_LOW,
                SupportTicket::PRIORITY_NORMAL,
                SupportTicket::PRIORITY_HIGH,
                SupportTicket::PRIORITY_URGENT,
            ])],
            'description' => ['required', 'string', 'max:10000'],
        ]);

        if (! empty($validated['property_id'])) {
            $property = Property::findOrFail($validated['property_id']);

            if ($property->branch_id !== null && (int) $property->branch_id !== (int) $validated['branch_id']) {
                throw ValidationException::withMessages([
                    'property_id' => 'The selected property does not belong to the selected branch.',
                ]);
            }

            if (
                $user->role === UserRoles::PROPERTY_OWNER
                && $property->owner?->user_id !== $user->id
            ) {
                throw ValidationException::withMessages([
                    'property_id' => 'You may only reference one of your own properties.',
                ]);
            }
        }

        $ticket = DB::transaction(function () use ($request, $validated, $user): SupportTicket {
            $ticket = SupportTicket::create([
                'user_id' => $user->id,
                'branch_id' => $validated['branch_id'],
                'property_id' => $validated['property_id'] ?? null,
                'subject' => $validated['subject'],
                'category' => $validated['category'],
                'description' => $validated['description'],
                'priority' => $validated['priority'],
                'status' => SupportTicket::STATUS_OPEN,
            ]);

            $ticket->histories()->create([
                'performed_by' => $user->id,
                'action' => 'created',
                'description' => 'Inquiry submitted.',
            ]);

            $this->recordAudit(
                $request,
                $user,
                'CREATE_INQUIRY',
                'SupportTicket',
                $ticket->id,
                "Submitted inquiry #{$ticket->id}: {$ticket->subject}.",
                [
                    'branch_id' => $ticket->branch_id,
                    'property_id' => $ticket->property_id,
                    'category' => $ticket->category,
                    'priority' => $ticket->priority,
                ],
            );

            return $ticket;
        });

        $supportTeam = User::query()
            ->where('branch_id', $ticket->branch_id)
            ->whereIn('role', [UserRoles::BRANCH_MANAGER->value, UserRoles::RECEPTIONIST->value])
            ->get();
        $this->notifyUsers(
            $supportTeam,
            'New support inquiry',
            "Inquiry #{$ticket->id} was submitted: {$ticket->subject}.",
            'support_ticket_created'
        );

        return redirect()
            ->route($this->routePrefixFor($user).'.show', $ticket)
            ->with('success', 'Your inquiry has been submitted.');
    }

    public function show(SupportTicket $ticket): View
    {
        $user = request()->user();
        Gate::authorize('view', $ticket);

        $ticket->load([
            'user:id,name',
            'branch:id,name',
            'property:id,title',
            'assignee:id,name,role',
            'messages' => fn ($query) => $query->with('sender:id,name,role')->orderBy('id'),
            'histories' => fn ($query) => $query->with('performer:id,name')->orderBy('id'),
        ]);

        return view('support-tickets.show', [
            'ticket' => $ticket,
            'layout' => $this->layoutFor($user),
            'routePrefix' => $this->routePrefixFor($user),
            'isCustomer' => in_array($user->role, [UserRoles::CLIENT, UserRoles::PROPERTY_OWNER], true),
            'canReply' => $user->can('reply', $ticket),
            'canAssign' => $user->can('assign', $ticket),
            'canManageStatus' => $user->can('manageStatus', $ticket),
            'canReopen' => $user->can('reopen', $ticket),
            'assignableUsers' => $user->can('assign', $ticket)
                ? $this->assignableUsers($user, (int) $ticket->branch_id)->get(['id', 'name', 'role'])
                : collect(),
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('reply', $ticket);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:10000'],
        ]);

        DB::transaction(function () use ($request, $ticket, $user, $validated): void {
            $message = $ticket->messages()->create([
                'sender_id' => $user->id,
                'message' => $validated['message'],
            ]);

            $ticket->touch();

            $this->recordAudit(
                $request,
                $user,
                'CREATE_INQUIRY_MESSAGE',
                'TicketMessage',
                $message->id,
                "Added a reply to inquiry #{$ticket->id}.",
                [
                    'ticket_id' => $ticket->id,
                    'sender_role' => $user->role->value,
                ],
            );
        });

        $ticket->loadMissing(['user', 'assignee']);
        $this->notifyUsers(
            [$ticket->user, $ticket->assignee],
            'New support reply',
            "A new reply was added to inquiry #{$ticket->id}: {$ticket->subject}.",
            'support_ticket_reply'
        );

        return $this->ticketRedirect($user, $ticket)->with('success', 'Your reply has been added.');
    }

    public function assign(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('assign', $ticket);

        $assignableUsers = $this->assignableUsers($user, (int) $ticket->branch_id)->get();
        $validated = $request->validate([
            'assigned_to' => ['required', Rule::in($assignableUsers->modelKeys())],
        ]);
        $assignee = $assignableUsers->firstWhere('id', (int) $validated['assigned_to']);

        if (! $assignee) {
            throw ValidationException::withMessages([
                'assigned_to' => 'Select an active staff member who can handle this inquiry.',
            ]);
        }

        $action = $ticket->assigned_to === null ? 'escalated' : 'reassigned';
        $ticket->loadMissing('assignee:id,name');
        $previousAssignee = $ticket->assignee?->name;

        $previousAssigneeId = $ticket->assigned_to;

        DB::transaction(function () use ($request, $ticket, $assignee, $user, $action, $previousAssignee, $previousAssigneeId): void {
            $ticket->update([
                'assigned_to' => $assignee->id,
                'status' => SupportTicket::STATUS_ESCALATED,
                'escalated_to_role' => $assignee->role->value,
                'escalated_by' => $user->id,
            ]);

            $description = $action === 'reassigned' && $previousAssignee
                ? "Reassigned from {$previousAssignee} to {$assignee->name} ({$assignee->role->label()})."
                : "Assigned to {$assignee->name} ({$assignee->role->label()}).";

            $ticket->histories()->create([
                'performed_by' => $user->id,
                'action' => $action,
                'description' => $description,
            ]);

            $this->recordAudit(
                $request,
                $user,
                $action === 'escalated' ? 'ESCALATE_INQUIRY' : 'REASSIGN_INQUIRY',
                'SupportTicket',
                $ticket->id,
                $description,
                [
                    'previous_assigned_to' => $previousAssigneeId,
                    'assigned_to' => $assignee->id,
                    'assigned_role' => $assignee->role->value,
                ],
            );
        });

        $ticket->loadMissing('user');
        $this->notifyUsers(
            [$assignee, $ticket->user],
            'Support inquiry assigned',
            "Inquiry #{$ticket->id} has been assigned to {$assignee->name}.",
            'support_ticket_assigned'
        );

        $redirect = $user->can('view', $ticket)
            ? $this->ticketRedirect($user, $ticket)
            : redirect()->route($this->routePrefixFor($user).'.index');

        return $redirect->with('success', 'The inquiry assignment has been updated.');
    }

    public function updateStatus(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('manageStatus', $ticket);

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                SupportTicket::STATUS_IN_PROGRESS,
                SupportTicket::STATUS_RESOLVED,
                SupportTicket::STATUS_CLOSED,
            ])],
        ]);
        $status = $validated['status'];

        if ($status === SupportTicket::STATUS_CLOSED && $ticket->status !== SupportTicket::STATUS_RESOLVED) {
            throw ValidationException::withMessages([
                'status' => 'An inquiry must be resolved before it can be closed.',
            ]);
        }

        if ($status === SupportTicket::STATUS_IN_PROGRESS && $ticket->status === SupportTicket::STATUS_RESOLVED) {
            throw ValidationException::withMessages([
                'status' => 'Reopen this inquiry before moving it back to in progress.',
            ]);
        }

        $previousStatus = $ticket->status;

        DB::transaction(function () use ($request, $ticket, $user, $status, $previousStatus): void {
            $ticket->update([
                'status' => $status,
                'resolved_at' => $status === SupportTicket::STATUS_RESOLVED ? now() : $ticket->resolved_at,
                'resolved_by' => $status === SupportTicket::STATUS_RESOLVED ? $user->id : $ticket->resolved_by,
            ]);

            $action = match ($status) {
                SupportTicket::STATUS_RESOLVED => 'resolved',
                SupportTicket::STATUS_CLOSED => 'closed',
                default => 'status_changed',
            };

            $ticket->histories()->create([
                'performed_by' => $user->id,
                'action' => $action,
                'description' => 'Status changed to '.str_replace('_', ' ', $status).'.',
            ]);

            $auditAction = match ($status) {
                SupportTicket::STATUS_RESOLVED => 'RESOLVE_INQUIRY',
                SupportTicket::STATUS_CLOSED => 'CLOSE_INQUIRY',
                default => 'UPDATE_INQUIRY_STATUS',
            };

            $this->recordAudit(
                $request,
                $user,
                $auditAction,
                'SupportTicket',
                $ticket->id,
                "Changed inquiry #{$ticket->id} status from {$previousStatus} to {$status}.",
                [
                    'previous_status' => $previousStatus,
                    'status' => $status,
                ],
            );
        });

        $ticket->loadMissing(['user', 'assignee']);
        $this->notifyUsers(
            [$ticket->user, $ticket->assignee],
            'Support inquiry updated',
            "Inquiry #{$ticket->id} status changed to ".str_replace('_', ' ', $status).'.',
            'support_ticket_status'
        );

        return $this->ticketRedirect($user, $ticket)->with('success', 'The inquiry status has been updated.');
    }

    public function reopen(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('reopen', $ticket);

        $previousStatus = $ticket->status;

        DB::transaction(function () use ($request, $ticket, $user, $previousStatus): void {
            $ticket->update([
                'status' => SupportTicket::STATUS_OPEN,
                'resolved_at' => null,
                'resolved_by' => null,
            ]);

            $ticket->histories()->create([
                'performed_by' => $user->id,
                'action' => 'reopened',
                'description' => 'Inquiry reopened for further assistance.',
            ]);

            $this->recordAudit(
                $request,
                $user,
                'REOPEN_INQUIRY',
                'SupportTicket',
                $ticket->id,
                "Reopened inquiry #{$ticket->id}.",
                [
                    'previous_status' => $previousStatus,
                    'status' => SupportTicket::STATUS_OPEN,
                ],
            );
        });

        $ticket->loadMissing(['user', 'assignee']);
        $this->notifyUsers(
            [$ticket->user, $ticket->assignee],
            'Support inquiry reopened',
            "Inquiry #{$ticket->id} has been reopened.",
            'support_ticket_reopened'
        );

        return $this->ticketRedirect($user, $ticket)->with('success', 'The inquiry has been reopened.');
    }

    private function visibleTickets(User $user): Builder
    {
        return match ($user->role) {
            UserRoles::ADMIN => SupportTicket::query(),
            UserRoles::BRANCH_MANAGER,
            UserRoles::RECEPTIONIST => SupportTicket::query()->where('branch_id', $user->branch_id),
            UserRoles::STAFF => SupportTicket::query()->where('assigned_to', $user->id),
            UserRoles::CLIENT,
            UserRoles::PROPERTY_OWNER => SupportTicket::query()->where('user_id', $user->id),
        };
    }

    private function assignableUsers(User $user, int $branchId): Builder
    {
        $roles = match ($user->role) {
            UserRoles::ADMIN => [
                UserRoles::ADMIN,
                UserRoles::BRANCH_MANAGER,
                UserRoles::STAFF,
                UserRoles::RECEPTIONIST,
            ],
            UserRoles::BRANCH_MANAGER => [
                UserRoles::ADMIN,
                UserRoles::BRANCH_MANAGER,
                UserRoles::STAFF,
                UserRoles::RECEPTIONIST,
            ],
            UserRoles::STAFF => [
                UserRoles::ADMIN,
                UserRoles::BRANCH_MANAGER,
                UserRoles::STAFF,
            ],
            UserRoles::RECEPTIONIST => [
                UserRoles::ADMIN,
                UserRoles::BRANCH_MANAGER,
                UserRoles::STAFF,
            ],
            default => [],
        };

        return User::query()
            ->where('status', 'active')
            ->whereIn('role', array_map(fn (UserRoles $role): string => $role->value, $roles))
            ->where(function (Builder $branchQuery) use ($branchId): void {
                $branchQuery->where('role', UserRoles::ADMIN->value)
                    ->orWhere('branch_id', $branchId);
            })
            ->orderBy('name');
    }

    private function layoutFor(User $user): string
    {
        return match ($user->role) {
            UserRoles::ADMIN => 'admin.layouts.master',
            UserRoles::BRANCH_MANAGER => 'branch-manager.layouts.master',
            UserRoles::STAFF => 'staff.layouts.master',
            UserRoles::RECEPTIONIST => 'receptionist.layouts.master',
            UserRoles::PROPERTY_OWNER => 'owner.layouts.master',
            UserRoles::CLIENT => 'client.layouts.master',
        };
    }

    private function routePrefixFor(User $user): string
    {
        return match ($user->role) {
            UserRoles::ADMIN => 'admin.support',
            UserRoles::BRANCH_MANAGER => 'branch-manager.support',
            UserRoles::STAFF => 'staff.support',
            UserRoles::RECEPTIONIST => 'receptionist.inquiries',
            UserRoles::PROPERTY_OWNER => 'owner.inquiries',
            UserRoles::CLIENT => 'client.inquiries',
        };
    }

    private function ticketRedirect(User $user, SupportTicket $ticket): RedirectResponse
    {
        return redirect()->route($this->routePrefixFor($user).'.show', $ticket);
    }

    /**
     * @param  array<string, int|string|null>  $details
     */
    private function recordAudit(
        Request $request,
        User $actor,
        string $action,
        string $entityType,
        int $entityId,
        string $description,
        array $details = [],
    ): void {
        AuditLog::create([
            'actor_id' => $actor->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => $description,
            'details' => $details,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
