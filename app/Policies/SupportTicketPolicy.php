<?php

namespace App\Policies;

use App\Enums\UserRoles;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SupportTicketPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, SupportTicket $ticket): bool|Response
    {
        if ($ticket->user_id === $user->id || $user->role === UserRoles::ADMIN) {
            return true;
        }

        $canView = match ($user->role) {
            UserRoles::BRANCH_MANAGER,
            UserRoles::RECEPTIONIST => $user->branch_id !== null
                && (int) $user->branch_id === (int) $ticket->branch_id,
            UserRoles::STAFF => $user->branch_id !== null
                && (int) $user->branch_id === (int) $ticket->branch_id
                && $ticket->assigned_to === $user->id,
            default => false,
        };

        return $canView ? true : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [UserRoles::CLIENT, UserRoles::PROPERTY_OWNER], true);
    }

    public function reply(User $user, SupportTicket $ticket): bool
    {
        return $this->view($user, $ticket) === true
            && ! in_array($ticket->status, [SupportTicket::STATUS_RESOLVED, SupportTicket::STATUS_CLOSED], true);
    }

    public function assign(User $user, SupportTicket $ticket): bool
    {
        return in_array($user->role, [
            UserRoles::ADMIN,
            UserRoles::BRANCH_MANAGER,
            UserRoles::STAFF,
            UserRoles::RECEPTIONIST,
        ], true)
            && $this->view($user, $ticket) === true
            && ! in_array($ticket->status, [SupportTicket::STATUS_RESOLVED, SupportTicket::STATUS_CLOSED], true);
    }

    public function manageStatus(User $user, SupportTicket $ticket): bool
    {
        return in_array($user->role, [
            UserRoles::ADMIN,
            UserRoles::BRANCH_MANAGER,
            UserRoles::STAFF,
            UserRoles::RECEPTIONIST,
        ], true)
            && $this->view($user, $ticket) === true
            && $ticket->status !== SupportTicket::STATUS_CLOSED;
    }

    public function reopen(User $user, SupportTicket $ticket): bool
    {
        return $ticket->status === SupportTicket::STATUS_RESOLVED
            && $this->view($user, $ticket) === true;
    }
}
