<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Property;
use App\Models\Entity\Viewing;
use App\Models\Entity\ViewingFeedback;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ScheduleController extends Controller
{
    public function index(): View
    {
        $client = Auth::user()->clientProfile;

        abort_unless($client, 403, 'You do not have a Client profile.');

        $viewings = Viewing::query()
            ->with(['application.property', 'application.reviewer', 'staff.user', 'feedback'])
            ->whereHas('application', fn (Builder $query) => $query->where('client_id', $client->id))
            ->orderByDesc('scheduled_at')
            ->get();

        return view('viewings.index', [
            'layout' => 'client.layouts.master',
            'activeNav' => 'schedule',
            'pageTitle' => 'Your Appointments',
            'pageDescription' => 'Track your upcoming viewings and application decisions.',
            'containerClass' => 'container-xxl px-3 px-lg-4 py-4 py-lg-5',
            'viewings' => $viewings,
            'rejectionReasons' => ViewingFeedback::REJECTION_REASONS,
            'showClient' => false,
            'canManageFeedback' => false,
        ]);
    }

    public function store(Request $request, Application $application): RedirectResponse
    {
        $client = Auth::user()->clientProfile;

        abort_unless($client && $application->client_id === $client->id, 404);
        abort_unless(
            in_array($application->status, [
                Application::STATUS_PENDING,
                Application::STATUS_UNDER_REVIEW,
                Application::STATUS_APPROVED,
            ], true),
            404
        );
        abort_unless($application->property?->status === Property::STATUS_AVAILABLE, 404);

        $data = $request->validate([
            'scheduled_at' => ['required', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($application->viewings()
            ->active()
            ->where('scheduled_at', '>=', now())
            ->exists()) {
            return back()->withInput()->withErrors([
                'scheduled_at' => 'You already have an upcoming viewing for this application.',
            ]);
        }

        $scheduledAt = Carbon::parse($data['scheduled_at']);
        $hasConflict = Viewing::query()
            ->active()
            ->overlapping($scheduledAt)
            ->whereHas('application', function (Builder $query) use ($application): void {
                $query->where(function (Builder $query) use ($application): void {
                    $query->where('client_id', $application->client_id)
                        ->orWhere('property_id', $application->property_id);
                });
            })
            ->exists();

        if ($hasConflict) {
            return back()->withInput()->withErrors([
                'scheduled_at' => 'You or this property already has a viewing scheduled around that time.',
            ]);
        }

        $viewing = DB::transaction(function () use ($application, $client, $data, $request, $scheduledAt): Viewing {
            $viewing = $application->viewings()->create([
                'scheduled_by' => Auth::id(),
                'scheduled_at' => $scheduledAt,
                'status' => Viewing::STATUS_SCHEDULED,
                'notes' => $data['notes'] ?? null,
            ]);

            AuditLog::create([
                'actor_id' => Auth::id(),
                'action' => 'REQUEST_VIEWING',
                'entity_type' => 'Viewing',
                'entity_id' => $viewing->id,
                'description' => "Client {$client->full_name} requested a viewing of {$application->property->title} for {$scheduledAt->format('d M Y, h:i A')}.",
                'details' => ['application_id' => $application->id],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $viewing;
        });

        $application->loadMissing('property.owner.user');
        $this->notifyUsers(
            $this->branchTeamUsers((int) $application->property->branch_id)
                ->merge([$application->property->owner?->user]),
            'Viewing requested',
            "A viewing for {$application->property->title} was requested for {$scheduledAt->format('d M Y, h:i A')}.",
            'viewing_requested'
        );

        return redirect()->route('client.schedule.index')
            ->with('status', 'Your viewing request has been scheduled.');
    }
}
