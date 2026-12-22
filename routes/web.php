<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DatabaseBackupController;
use App\Http\Controllers\Admin\OperationsController;
use App\Http\Controllers\Admin\PropertyController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BranchManager\ClientOwnerController as BranchManagerClientOwnerController;
use App\Http\Controllers\BranchManager\DashboardController as BranchManagerDashboardController;
use App\Http\Controllers\BranchManager\OperationsController as BranchManagerOperationsController;
use App\Http\Controllers\BranchManager\PropertyController as BranchManagerPropertyController;
use App\Http\Controllers\BranchManager\StaffController;
use App\Http\Controllers\Client\DashboardController as ClientDashboardController;
use App\Http\Controllers\Client\MessageController as ClientMessageController;
use App\Http\Controllers\Client\PaymentController;
use App\Http\Controllers\Client\PropertyController as ClientPropertyController;
use App\Http\Controllers\Client\ScheduleController as ClientScheduleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\Owner\FinanceController;
use App\Http\Controllers\Owner\LeaseController;
use App\Http\Controllers\Owner\MessageController as OwnerMessageController;
use App\Http\Controllers\Owner\PropertyController as OwnerPropertyController;
use App\Http\Controllers\Owner\ViewingController as OwnerViewingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Receptionist\AppointmentController as ReceptionistAppointmentController;
use App\Http\Controllers\Receptionist\ClientController as ReceptionistClientController;
use App\Http\Controllers\Receptionist\DashboardController as ReceptionistDashboardController;
use App\Http\Controllers\Receptionist\OwnerController as ReceptionistOwnerController;
use App\Http\Controllers\Receptionist\PropertyController as ReceptionistPropertyController;
use App\Http\Controllers\Staff\ApplicationController;
use App\Http\Controllers\Staff\ClientController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\MaintenanceController as StaffMaintenanceController;
use App\Http\Controllers\Staff\MessageController as StaffMessageController;
use App\Http\Controllers\Staff\PropertyController as StaffPropertyController;
use App\Http\Controllers\Staff\PropertyMatchingController;
use App\Http\Controllers\Staff\ViewingController as StaffViewingController;
use App\Http\Controllers\SupportTicketController;
use App\Models\Entity\Lease;
use App\Models\Entity\Property;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Home
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route(Auth::user()->dashboardRoute());
    }

    // Fetch 3 random available properties for guests
    $recommendedProperties = Property::where('status', Property::STATUS_AVAILABLE)
        ->inRandomOrder()
        ->take(3)
        ->get();

    return view('client.home', compact('recommendedProperties'));
})->name('home');

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/mfa', [MfaController::class, 'show'])->name('mfa.show');
    Route::post('/mfa', [MfaController::class, 'verify'])->name('mfa.verify');

    // PASSWORD RESET ROUTES
    Route::view('/forgot-password', 'auth.login')->name('password.request');
    Route::post('/forgot-password', [LoginController::class, 'sendResetLink'])->name('password.email');

    Route::get('/reset-password/{token}', [LoginController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [LoginController::class, 'resetPassword'])->name('password.store');
});

// Logout
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Auth & Email Verification
// Public so the Success page is visible after logging out
Route::get('/email/verify', fn () => view('auth.verify-email'))->name('verification.notice');

// Resend (now handled by the controller with rate limiting)
Route::post('/email/verification-notification', [RegisterController::class, 'resendVerification'])
    ->middleware('auth')
    ->name('verification.send');

// The signed link that marks the email as verified
Route::get('/email/verify/{id}/{hash}', function (Request $request) {
    $user = User::find($request->route('id'));

    if (! $user) {
        return redirect()->route('login')
            ->withErrors(['email' => 'This verification link has expired. The account no longer exists. Please register again.']);
    }

    if (! hash_equals((string) $request->route('hash'), sha1($user->getEmailForVerification()))) {
        abort(403, 'Invalid verification link.');
    }

    if (! $user->hasVerifiedEmail()) {
        $user->markEmailAsVerified();
        event(new Verified($user));
    }

    if (Auth::check()) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    return redirect()->route('verification.notice')->with('verified_success', true);

})->middleware('signed')->name('verification.verify');

// Authenticated/Protected Routes (only logged in AND verified users)
Route::middleware(['auth', 'verified'])->group(function () {
    // Universal Profile Routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::put('/profile/mfa', [ProfileController::class, 'toggleMfa'])->name('profile.mfa.toggle');
    Route::put('/profile/email', [ProfileController::class, 'updateEmail'])->name('profile.email.update');
    Route::get('/profile/email/verify/{token}', [ProfileController::class, 'verifyEmailChange'])->name('profile.email.verify');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Client
    Route::prefix('client')->name('client.')->group(function () {
        Route::get('/dashboard', [ClientDashboardController::class, 'index'])->name('dashboard');
        Route::get('/schedule', [ClientScheduleController::class, 'index'])->name('schedule.index');

        // Property market search
        Route::get('/properties', [ClientPropertyController::class, 'index'])->name('properties.index');
        Route::get('/properties/{property}', [ClientPropertyController::class, 'show'])->name('properties.show');

        // Applications
        Route::get('/applications', [ClientPropertyController::class, 'myApplications'])->name('applications.index');
        Route::get('/applications/{application}', [ClientPropertyController::class, 'showApplication'])->name('applications.show');
        Route::post('/properties/{property}/apply', [ClientPropertyController::class, 'apply'])->name('applications.store');
        Route::post('/applications/{application}/withdraw', [ClientPropertyController::class, 'withdraw'])->name('applications.withdraw');
        Route::post('/applications/{application}/viewings', [ClientScheduleController::class, 'store'])->name('applications.viewings.store');

        // Lease
        Route::post('/leases/{lease}/sign', [ClientPropertyController::class, 'signLease'])->name('leases.sign');

        // Leased Properties & Payments
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/{lease}', [PaymentController::class, 'show'])->name('payments.show');
        Route::post('/payments/{payment}/submit', [PaymentController::class, 'submitPayment'])->name('payments.submit');

        // Inquiries and support tickets
        Route::get('/inquiries', [SupportTicketController::class, 'index'])->name('inquiries.index');
        Route::get('/inquiries/create', [SupportTicketController::class, 'create'])->name('inquiries.create');
        Route::post('/inquiries', [SupportTicketController::class, 'store'])->name('inquiries.store');
        Route::get('/inquiries/{ticket}', [SupportTicketController::class, 'show'])->name('inquiries.show');
        Route::post('/inquiries/{ticket}/messages', [SupportTicketController::class, 'reply'])->name('inquiries.reply');
        Route::post('/inquiries/{ticket}/reopen', [SupportTicketController::class, 'reopen'])->name('inquiries.reopen');

        // Messages
        Route::get('/messages', [ClientMessageController::class, 'index'])->name('messages.index');
        Route::get('/messages/{application}', [ClientMessageController::class, 'show'])->name('messages.show');
        Route::post('/messages/{application}', [ClientMessageController::class, 'store'])
            ->middleware('throttle:20,1')
            ->name('messages.store');

        // Dummy pages - use this as reference/ improve from it
        // Route::view('/messages', 'client.messages.index')->name('messages');
        // Route::view('/applications', 'client.applications.index')->name('applications');
        // Route::view('/leases', 'client.leases.index')->name('leases');
    });

    // Owner
    Route::prefix('owner')->name('owner.')->group(function () {
        Route::get('/dashboard', [OwnerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/viewings', [OwnerViewingController::class, 'index'])->name('viewings.index');

        // Property Management
        Route::get('/properties', [OwnerPropertyController::class, 'index'])->name('properties.index');
        Route::get('/properties/create', [OwnerPropertyController::class, 'create'])->name('properties.create');
        Route::post('/properties', [OwnerPropertyController::class, 'store'])->name('properties.store');
        Route::get('/properties/{property}', [OwnerPropertyController::class, 'show'])->name('properties.show');
        Route::get('/properties/{property}/edit', [OwnerPropertyController::class, 'edit'])->name('properties.edit');
        Route::put('/properties/{property}', [OwnerPropertyController::class, 'update'])->name('properties.update');
        Route::delete('/properties/{property}', [OwnerPropertyController::class, 'destroy'])->name('properties.destroy');

        // Messages
        Route::get('/messages', [OwnerMessageController::class, 'index'])->name('messages.index');
        Route::get('/messages/{application}', [OwnerMessageController::class, 'show'])->name('messages.show');
        Route::post('/messages/{application}', [OwnerMessageController::class, 'store'])
            ->middleware('throttle:20,1')
            ->name('messages.store');

        // Lease
        Route::get('/leases', [LeaseController::class, 'index'])->name('leases.index');
        Route::get('/leases/{lease}', [LeaseController::class, 'show'])->name('leases.show');
        Route::post('/leases/{lease}/sign', [OwnerPropertyController::class, 'signLease'])->name('leases.sign');

        // Finance
        Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
        Route::get('/finance/export', [FinanceController::class, 'export'])->name('finance.export');
        Route::get('/finance/{lease}', fn (Lease $lease) => redirect()->route('owner.leases.show', $lease))->name('finance.show');

        // Inquiries and support tickets
        Route::get('/inquiries', [SupportTicketController::class, 'index'])->name('inquiries.index');
        Route::get('/inquiries/create', [SupportTicketController::class, 'create'])->name('inquiries.create');
        Route::post('/inquiries', [SupportTicketController::class, 'store'])->name('inquiries.store');
        Route::get('/inquiries/{ticket}', [SupportTicketController::class, 'show'])->name('inquiries.show');
        Route::post('/inquiries/{ticket}/messages', [SupportTicketController::class, 'reply'])->name('inquiries.reply');
        Route::post('/inquiries/{ticket}/reopen', [SupportTicketController::class, 'reopen'])->name('inquiries.reopen');
    });

    // Staff
    Route::prefix('staff')->name('staff.')->group(function () {
        Route::get('/dashboard', [StaffDashboardController::class, 'index'])->name('dashboard');
        Route::get('/viewings', [StaffViewingController::class, 'index'])->name('viewings.index');
        Route::post('/viewings/{viewing}/complete', [StaffViewingController::class, 'complete'])->name('viewings.complete');
        Route::get('/viewings/{viewing}/feedback', [StaffViewingController::class, 'showFeedback'])->name('viewings.feedback.show');
        Route::post('/viewings/{viewing}/feedback', [StaffViewingController::class, 'saveFeedback'])->name('viewings.feedback');

        // Property Management
        Route::get('/properties', [StaffPropertyController::class, 'index'])->name('properties.index');
        Route::get('/properties/{property}', [StaffPropertyController::class, 'show'])->name('properties.show');

        // Registrations
        Route::get('/property-registrations', [StaffPropertyController::class, 'registrations'])->name('properties.registrations');
        Route::post('/properties/{property}/approve', [StaffPropertyController::class, 'approve'])->name('properties.approve');
        Route::post('/properties/{property}/reject', [StaffPropertyController::class, 'reject'])->name('properties.reject');

        // Property Matching
        Route::get('/property-matching', [PropertyMatchingController::class, 'index'])->name('property-matching.index');
        Route::post('/property-matching/{client}/confirm', [PropertyMatchingController::class, 'confirm'])->name('property-matching.confirm');
        Route::delete('/property-matching/{client}/{property}/remove', [PropertyMatchingController::class, 'remove'])->name('property-matching.remove');

        // Client Overview
        Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
        Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');

        // Applications
        Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show');
        Route::post('/applications/{application}/approve', [ApplicationController::class, 'approve'])->name('applications.approve');
        Route::post('/applications/{application}/reject', [ApplicationController::class, 'reject'])->name('applications.reject');

        // Maintenance Requests
        Route::get('/maintenance', [StaffMaintenanceController::class, 'index'])->name('maintenance.index');
        Route::get('/maintenance/create', [StaffMaintenanceController::class, 'create'])->name('maintenance.create');
        Route::post('/maintenance', [StaffMaintenanceController::class, 'store'])->name('maintenance.store');
        Route::get('/maintenance/{maintenance}', [StaffMaintenanceController::class, 'show'])->name('maintenance.show');
        Route::post('/maintenance/{maintenance}/resolve', [StaffMaintenanceController::class, 'resolve'])->name('maintenance.resolve');
        Route::post('/maintenance/{maintenance}/reopen', [StaffMaintenanceController::class, 'reopen'])->name('maintenance.reopen');
        // Leases
        Route::get('/leases', [App\Http\Controllers\Staff\LeaseController::class, 'index'])->name('leases.index');
        Route::get('/leases/create', [App\Http\Controllers\Staff\LeaseController::class, 'create'])->name('leases.create');
        Route::post('/leases', [App\Http\Controllers\Staff\LeaseController::class, 'store'])->name('leases.store');
        Route::get('/leases/{lease}', [App\Http\Controllers\Staff\LeaseController::class, 'show'])->name('leases.show');
        Route::post('/leases/{lease}/activate', [App\Http\Controllers\Staff\LeaseController::class, 'activate'])->name('leases.activate');

        // Payments
        Route::get('/payments', [App\Http\Controllers\Staff\PaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/{payment}/mark-paid', [App\Http\Controllers\Staff\PaymentController::class, 'markPaid'])->name('payments.mark-paid');

        // Messages (read only oversight)
        Route::get('/messages', [StaffMessageController::class, 'index'])->name('messages.index');
        Route::get('/messages/{application}', [StaffMessageController::class, 'show'])->name('messages.show');

        // Support tickets assigned to staff
        Route::get('/support', [SupportTicketController::class, 'index'])->name('support.index');
        Route::get('/support/{ticket}', [SupportTicketController::class, 'show'])->name('support.show');
        Route::post('/support/{ticket}/messages', [SupportTicketController::class, 'reply'])->name('support.reply');
        Route::post('/support/{ticket}/assignment', [SupportTicketController::class, 'assign'])->name('support.assign');
        Route::post('/support/{ticket}/status', [SupportTicketController::class, 'updateStatus'])->name('support.status');
        Route::post('/support/{ticket}/reopen', [SupportTicketController::class, 'reopen'])->name('support.reopen');
    });

    // Receptionist
    Route::prefix('receptionist')->name('receptionist.')->group(function () {
        Route::get('/dashboard', [ReceptionistDashboardController::class, 'index'])->name('dashboard');

        // Appointment Coordination
        Route::get('/appointments', [ReceptionistAppointmentController::class, 'index'])->name('appointments.index');
        Route::get('/appointments/create', [ReceptionistAppointmentController::class, 'create'])->name('appointments.create');
        Route::post('/appointments', [ReceptionistAppointmentController::class, 'store'])->name('appointments.store');
        Route::get('/appointments/{viewing}/edit', [ReceptionistAppointmentController::class, 'edit'])->name('appointments.edit');
        Route::put('/appointments/{viewing}', [ReceptionistAppointmentController::class, 'update'])->name('appointments.update');
        Route::patch('/appointments/{viewing}/cancel', [ReceptionistAppointmentController::class, 'cancel'])->name('appointments.cancel');

        // Branch support inbox
        Route::get('/inquiries', [SupportTicketController::class, 'index'])->name('inquiries.index');
        Route::get('/inquiries/{ticket}', [SupportTicketController::class, 'show'])->name('inquiries.show');
        Route::post('/inquiries/{ticket}/messages', [SupportTicketController::class, 'reply'])->name('inquiries.reply');
        Route::post('/inquiries/{ticket}/assignment', [SupportTicketController::class, 'assign'])->name('inquiries.assign');
        Route::post('/inquiries/{ticket}/status', [SupportTicketController::class, 'updateStatus'])->name('inquiries.status');
        Route::post('/inquiries/{ticket}/reopen', [SupportTicketController::class, 'reopen'])->name('inquiries.reopen');

        // Client Management
        Route::get('/clients', [ReceptionistClientController::class, 'index'])->name('clients.index');
        Route::get('/clients/{client}', [ReceptionistClientController::class, 'show'])->name('clients.show');
        Route::get('/clients/{client}/edit', [ReceptionistClientController::class, 'edit'])->name('clients.edit');
        Route::put('/clients/{client}', [ReceptionistClientController::class, 'update'])->name('clients.update');

        // Owner Management
        Route::get('/property-owners', [ReceptionistOwnerController::class, 'index'])->name('owners.index');
        Route::get('/property-owners/{owner}', [ReceptionistOwnerController::class, 'show'])->name('owners.show');
        Route::get('/property-owners/{owner}/edit', [ReceptionistOwnerController::class, 'edit'])->name('owners.edit');
        Route::put('/property-owners/{owner}', [ReceptionistOwnerController::class, 'update'])->name('owners.update');

        // Property Search (read only, restricted to the receptionist's own branch)
        Route::get('/properties', [ReceptionistPropertyController::class, 'index'])->name('properties.index');
        Route::get('/properties/{property}', [ReceptionistPropertyController::class, 'show'])->name('properties.show');
    });

    // Branch Manager
    Route::prefix('branch-manager')->name('branch-manager.')->group(function () {
        Route::get('/dashboard', [BranchManagerDashboardController::class, 'index'])->name('dashboard');

        // Staff Management
        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::get('/staff/{staff}', [StaffController::class, 'show'])->name('staff.show');
        Route::get('/staff/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');
        Route::put('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
        Route::post('/staff/{staff}/suspend', [StaffController::class, 'suspend'])->name('staff.suspend');
        Route::post('/staff/{staff}/reactivate', [StaffController::class, 'reactivate'])->name('staff.reactivate');

        // Clients & Owners
        Route::get('/clients-owners', [BranchManagerClientOwnerController::class, 'index'])->name('clients-owners.index');

        // Properties
        Route::get('/properties', [BranchManagerPropertyController::class, 'view'])->name('properties.index');
        Route::get('/properties/{property}', [BranchManagerPropertyController::class, 'show'])->name('properties.show');
        Route::get('/property-registrations', [BranchManagerPropertyController::class, 'registrations'])->name('properties.registrations');
        Route::get('/property-registrations/{registration}', [BranchManagerPropertyController::class, 'showRegistration'])->name('properties.registrations.show');

        // Operations Oversight
        Route::get('/applications', [BranchManagerOperationsController::class, 'applications'])->name('operations.applications');
        Route::get('/applications/{application}', [BranchManagerOperationsController::class, 'showApplication'])->name('operations.applications.show');
        Route::get('/viewings', [BranchManagerOperationsController::class, 'viewings'])->name('operations.viewings');
        Route::get('/leases', [BranchManagerOperationsController::class, 'leases'])->name('operations.leases');
        Route::get('/payments', [BranchManagerOperationsController::class, 'payments'])->name('operations.payments');
        Route::get('/maintenance', [BranchManagerOperationsController::class, 'maintenance'])->name('operations.maintenance');
        Route::get('/maintenance/{maintenance}', [BranchManagerOperationsController::class, 'showMaintenance'])->name('operations.maintenance.show');
        Route::get('/reports', [BranchManagerOperationsController::class, 'reports'])->name('operations.reports');

        // Support Tickets
        Route::get('/support', [SupportTicketController::class, 'index'])->name('support.index');
        Route::get('/support/{ticket}', [SupportTicketController::class, 'show'])->name('support.show');
        Route::post('/support/{ticket}/messages', [SupportTicketController::class, 'reply'])->name('support.reply');
        Route::post('/support/{ticket}/assignment', [SupportTicketController::class, 'assign'])->name('support.assign');
        Route::post('/support/{ticket}/status', [SupportTicketController::class, 'updateStatus'])->name('support.status');
        Route::post('/support/{ticket}/reopen', [SupportTicketController::class, 'reopen'])->name('support.reopen');
    });

    // Admin User Management Routes
    Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/backups', [DatabaseBackupController::class, 'download'])->name('database-backup.download');

        // System-wide support tickets
        Route::get('/support', [SupportTicketController::class, 'index'])->name('support.index');
        Route::get('/support/{ticket}', [SupportTicketController::class, 'show'])->name('support.show');
        Route::post('/support/{ticket}/messages', [SupportTicketController::class, 'reply'])->name('support.reply');
        Route::post('/support/{ticket}/assignment', [SupportTicketController::class, 'assign'])->name('support.assign');
        Route::post('/support/{ticket}/status', [SupportTicketController::class, 'updateStatus'])->name('support.status');
        Route::post('/support/{ticket}/reopen', [SupportTicketController::class, 'reopen'])->name('support.reopen');

        // User Management Routes
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('users.suspend');
        Route::post('/users/{user}/reactivate', [AdminUserController::class, 'reactivate'])->name('users.reactivate');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        // Requests (Must go ABOVE the wildcard /users/{user} routes)
        Route::get('/requests', [AdminUserController::class, 'requests'])->name('users.requests');

        // Request Approvals
        Route::post('/users/{user}/approve', [AdminUserController::class, 'approveRequest'])->name('users.approve');
        Route::post('/users/{user}/reject', [AdminUserController::class, 'rejectRequest'])->name('users.reject');

        // branch management
        Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
        Route::get('/branches/create', [BranchController::class, 'create'])->name('branches.create');
        Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
        Route::get('/branches/{branch}/edit', [BranchController::class, 'edit'])->name('branches.edit');
        Route::put('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
        Route::delete('/branches/{branch}', [BranchController::class, 'destroy'])->name('branches.destroy');

        // Property Management
        Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');
        Route::get('/properties/{property}', [PropertyController::class, 'show'])->name('properties.show');
        Route::post('/properties/{property}/approve', [PropertyController::class, 'approve'])->name('properties.approve');
        Route::post('/properties/{property}/reject', [PropertyController::class, 'reject'])->name('properties.reject');
        Route::delete('/properties/{property}', [PropertyController::class, 'destroy'])->name('properties.destroy');

        // Operations
        Route::get('/applications', [OperationsController::class, 'applications'])->name('operations.applications');
        Route::get('/applications/{application}', [OperationsController::class, 'showApplication'])->name('operations.applications.show');
        Route::get('/viewings', [OperationsController::class, 'viewings'])->name('operations.viewings');
        Route::get('/leases', [OperationsController::class, 'leases'])->name('operations.leases');
        Route::get('/payments', [OperationsController::class, 'payments'])->name('operations.payments');
        Route::get('/maintenance', [OperationsController::class, 'maintenance'])->name('operations.maintenance');
        Route::get('/maintenance/{maintenance}', [OperationsController::class, 'showMaintenance'])->name('operations.maintenance.show');

        // Audit Logs
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});
