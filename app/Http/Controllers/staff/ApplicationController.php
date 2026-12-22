<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ApplicationController extends Controller
{
    // list all applications belonging to properties in the staff member's branch
    public function index(Request $request)
    {
        // get the branch of the currently logged in staff member
        $branchId = Auth::user()->branch_id;

        $applications = Application::query()
            // eager load the relationships so the view does not trigger extra queries
            ->with(['property', 'client.user', 'reviewer'])
            // restrict to applications whose property is in the staff's own branch
            ->whereHas('property', fn ($q) => $q->where('branch_id', $branchId))
            // search by property title or client name
            ->when($request->input('search'), function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->whereHas('property', fn ($p) => $p->where('title', 'like', "%{$search}%"))
                        ->orWhereHas('client.user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            // filter by application status (pending / approved / rejected)
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            // newest applications first
            ->latest('submitted_at')
            ->paginate(10)
            ->withQueryString();

        // fetch the latest viewing for each listed application in one query
        $applicationIds = $applications->pluck('id');

        $viewings = DB::table('viewings')
            ->whereIn('application_id', $applicationIds)
            ->orderByDesc('scheduled_at')
            ->get()
            ->groupBy('application_id')
            ->map(fn ($rows) => $rows->first());

        // attach the latest viewing object to each application model for the view
        foreach ($applications as $application) {
            $application->latestViewing = $viewings[$application->id] ?? null;
        }

        return view('staff.applications.index', compact('applications'));
    }

    // show the full details of a single application and decision controls
    public function show(Application $application)
    {
        // block access if the application does not belong to staff's branch
        $this->authorizeBranch($application);

        // eager load details needed for the view
        $application->load(['property.branch', 'property.owner.user', 'client.user', 'reviewer']);

        // fetch the latest viewing and feedback so staff can judge before approving
        $viewing = DB::table('viewings')
            ->where('application_id', $application->id)
            ->orderByDesc('scheduled_at')
            ->first();

        $feedback = $viewing
            ? DB::table('viewing_feedback')->where('viewing_id', $viewing->id)->first()
            : null;

        return view('staff.applications.show', compact('application', 'viewing', 'feedback'));
    }

    // approve a pending application
    public function approve(Application $application)
    {
        // block access if the application does not belong to staff's branch
        $this->authorizeBranch($application);

        // only pending applications can be approved
        if ($application->status !== 'pending') {
            return back()->with('error', 'This application has already been reviewed.');
        }

        // mark the application as approved and record who reviewed it
        $application->update([
            'status' => 'approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        $application->loadMissing(['client.user', 'property.owner.user']);
        $this->notifyUsers(
            [$application->client?->user],
            'Application approved',
            "Your application for {$application->property?->title} has been approved.",
            'application_approved'
        );
        $this->notifyUsers(
            [$application->property?->owner?->user],
            'Application approved',
            "A client's application for {$application->property?->title} has been approved.",
            'application_approved'
        );

        return redirect()->route('staff.applications.show', $application)
            ->with('status', 'Application approved.');
    }

    // reject a pending application with an optional reason for the client
    public function reject(Request $request, Application $application)
    {
        // block access if the application does not belong to staff's branch
        $this->authorizeBranch($application);

        // only pending applications can be rejected
        if ($application->status !== 'pending') {
            return back()->with('error', 'This application has already been reviewed.');
        }

        // rejection note is optional, max 2000 characters
        $data = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:2000'],
        ]);

        // mark the application as rejected and record who reviewed it + the reason
        $application->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'rejection_reason' => $data['rejection_reason'] ?? null,
        ]);

        $application->loadMissing(['client.user', 'property.owner.user']);
        $message = "The application for {$application->property?->title} was not approved.";
        if (! empty($data['rejection_reason'])) {
            $message .= ' Reason: '.$data['rejection_reason'];
        }
        $this->notifyUsers(
            [$application->client?->user, $application->property?->owner?->user],
            'Application rejected',
            $message,
            'application_rejected'
        );

        return redirect()->route('staff.applications.show', $application)
            ->with('status', 'Application rejected.');
    }

    // guard: ensure the application's property belongs to the staff's branch
    private function authorizeBranch(Application $application): void
    {
        abort_unless(
            $application->property && $application->property->branch_id === Auth::user()->branch_id,
            403,
            'This application belongs to another branch.'
        );
    }
}
