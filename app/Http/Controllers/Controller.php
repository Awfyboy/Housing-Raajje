<?php

namespace App\Http\Controllers;

use App\Enums\UserRoles;
use App\Models\User;
use App\Notifications\DatabaseNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Notification;

abstract class Controller
{
    protected function notifyUsers(
        iterable $recipients,
        string $title,
        string $message,
        string $type,
    ): void {
        $users = collect($recipients)
            ->filter(fn (mixed $recipient): bool => $recipient instanceof User
                && $recipient->exists
                && $recipient->id !== auth()->id())
            ->unique('id');

        if ($users->isNotEmpty()) {
            Notification::send($users, new DatabaseNotification($title, $message, $type));
        }
    }

    protected function branchTeamUsers(int $branchId): Collection
    {
        return User::query()
            ->where('branch_id', $branchId)
            ->whereIn('role', [
                UserRoles::BRANCH_MANAGER->value,
                UserRoles::RECEPTIONIST->value,
                UserRoles::STAFF->value,
            ])
            ->get();
    }
}
