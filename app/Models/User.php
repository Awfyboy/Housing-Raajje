<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRoles;
use App\Models\Entity\Admin;  
use App\Models\Entity\Branch;
use App\Models\Entity\BranchManager;
use App\Models\Entity\Client;
use App\Models\Entity\Owner;
use App\Models\Entity\Receptionist;
use App\Models\Entity\Staff;
use Database\Factories\UserFactory;
use App\Models\Entity\Message;
use App\Models\Entity\MaintenanceRequest;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Viewing;
use App\Models\Entity\Payment;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'phone',
    'role',
    'branch_id',
    'mfa_enabled',
    'status',
    'avatar_path',
    'pending_email',
    'pending_email_token',
    'admin_request_type',
    'admin_request_note',
    'admin_request_status',
    'email_verified_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRoles::class,
            'mfa_enabled' => 'boolean',
        ];
    }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            UserRoles::ADMIN            => 'admin.dashboard',
            UserRoles::BRANCH_MANAGER   => 'branch-manager.dashboard',
            UserRoles::STAFF            => 'staff.dashboard',
            UserRoles::RECEPTIONIST     => 'receptionist.dashboard',
            UserRoles::PROPERTY_OWNER   => 'owner.dashboard',
            UserRoles::CLIENT           => 'client.dashboard',
            default                     => 'home',
        };
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function admin(): HasOne
    {
        return $this->hasOne(Admin::class);
    }

    public function branchManager(): HasOne
    {
        return $this->hasOne(BranchManager::class);
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(Staff::class);
    }

    public function receptionist(): HasOne
    {
        return $this->hasOne(Receptionist::class);
    }

    public function ownerProfile(): HasOne
    {
        return $this->hasOne(Owner::class);
    }

    public function clientProfile(): HasOne
    {
        return $this->hasOne(Client::class);
    }

    public function mfaTokens(): HasMany
    {
        return $this->hasMany(MfaToken::class);
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function receivedMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'receiver_id');
    }

    public function reportedMaintenanceRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class, 'reported_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    public function scheduledViewings(): HasMany
    {
        return $this->hasMany(Viewing::class, 'scheduled_by');
    }

    public function recordedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'recorded_by');
    }

    public function submittedTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class, 'user_id');
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class, 'assigned_to');
    }

    public function ticketMessages(): HasMany
    {
        return $this->hasMany(TicketMessage::class, 'sender_id');
    }
}
