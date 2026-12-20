<?php

namespace Tests\Unit\Policies;

use App\Enums\UserRoles;
use App\Models\SupportTicket;
use App\Models\User;
use App\Policies\SupportTicketPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SupportTicketPolicyTest extends TestCase
{
    #[DataProvider('ticketViewerCases')]
    public function test_view_access_is_limited_by_role_and_branch(
        UserRoles $role,
        ?int $branchId,
        ?int $assignedTo,
        bool $expected,
    ): void {
        $user = new User;
        $user->id = 10;
        $user->role = $role;
        $user->branch_id = $branchId;

        $ticket = new SupportTicket;
        $ticket->user_id = 20;
        $ticket->branch_id = 3;
        $ticket->assigned_to = $assignedTo;
        $ticket->status = SupportTicket::STATUS_OPEN;

        $this->assertSame($expected, (new SupportTicketPolicy)->view($user, $ticket) === true);
    }

    public static function ticketViewerCases(): array
    {
        return [
            'admin can view all tickets' => [UserRoles::ADMIN, null, null, true],
            'branch manager can view branch tickets' => [UserRoles::BRANCH_MANAGER, 3, null, true],
            'branch manager cannot view other branches' => [UserRoles::BRANCH_MANAGER, 4, null, false],
            'receptionist can view branch inbox' => [UserRoles::RECEPTIONIST, 3, null, true],
            'receptionist cannot view other branches' => [UserRoles::RECEPTIONIST, 4, null, false],
            'assigned staff can view ticket' => [UserRoles::STAFF, 3, 10, true],
            'unassigned staff cannot view ticket' => [UserRoles::STAFF, 3, 11, false],
            'staff cannot view other branches' => [UserRoles::STAFF, 4, 10, false],
            'client cannot view another users ticket' => [UserRoles::CLIENT, null, null, false],
            'owner cannot view another users ticket' => [UserRoles::PROPERTY_OWNER, null, null, false],
        ];
    }

    #[DataProvider('ticketCreatorCases')]
    public function test_only_clients_and_owners_can_create_tickets(UserRoles $role, bool $expected): void
    {
        $user = new User;
        $user->role = $role;

        $this->assertSame($expected, (new SupportTicketPolicy)->create($user));
    }

    public static function ticketCreatorCases(): array
    {
        return [
            'client can create' => [UserRoles::CLIENT, true],
            'owner can create' => [UserRoles::PROPERTY_OWNER, true],
            'receptionist cannot create' => [UserRoles::RECEPTIONIST, false],
            'staff cannot create' => [UserRoles::STAFF, false],
            'manager cannot create' => [UserRoles::BRANCH_MANAGER, false],
            'admin cannot create' => [UserRoles::ADMIN, false],
        ];
    }
}
