<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Entity\AuditLog;
use App\Models\Entity\Viewing;
use App\Models\Entity\ViewingFeedback;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ViewingController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $staff = $user->staffProfile;

        abort_unless($staff && $user->branch_id, 403, 'You are not assigned to a branch.');

        $viewings = Viewing::query()
            ->with(['application.property', 'application.client', 'application.reviewer', 'staff.user', 'feedback'])
            ->where('staff_id', $staff->id)
            ->whereHas('application.property', fn (Builder $query) => $query->where('branch_id', $user->branch_id))
            ->orderByDesc('scheduled_at')
            ->get();

        return view('viewings.index', [
            'layout' => 'staff.layouts.master',
            'activeNav' => 'viewings',
            'pageTitle' => 'Viewing Schedule',
            'pageDescription' => 'View appointments assigned to you and their application outcomes.',
            'containerClass' => 'pb-4',
            'viewings' => $viewings,
            'rejectionReasons' => ViewingFeedback::REJECTION_REASONS,
            'showClient' => true,
            'canManageFeedback' => true,
        ]);
    }

    public function showFeedback(Viewing $viewing): View
    {
        $this->authorizeAssignedViewing($viewing);

        abort_unless(
            in_array($viewing->status, [
                Viewing::STATUS_SCHEDULED,
                Viewing::STATUS_CONFIRMED,
                Viewing::STATUS_COMPLETED,
            ], true),
            403,
            'This viewing cannot be completed or have feedback recorded.'
        );

        $viewing->loadMissing(['application.reviewer', 'feedback', 'staff.user']);

        return view('staff.viewings.feedback', [
            'viewing' => $viewing,
            'rejectionReasons' => ViewingFeedback::REJECTION_REASONS,
        ]);
    }

    public function complete(Request $request, Viewing $viewing): RedirectResponse
    {
        $this->authorizeAssignedViewing($viewing);

        abort_unless(
            in_array($viewing->status, [
                Viewing::STATUS_SCHEDULED,
                Viewing::STATUS_CONFIRMED,
            ], true),
            403,
            'Only scheduled or confirmed viewings can be marked completed.'
        );

        return redirect()->route('staff.viewings.feedback.show', $viewing)
            ->with('status', 'Please record the client feedback to complete this viewing.');
    }

    public function saveFeedback(Request $request, Viewing $viewing): RedirectResponse
    {
        $this->authorizeAssignedViewing($viewing);

        abort_if(
            $viewing->feedback()->exists(),
            403,
            'Feedback has already been recorded for this completed viewing.'
        );

        $interested = $request->boolean("feedback.{$viewing->id}.interested");

        $reasonCategoryRules = $interested
            ? ['prohibited', 'nullable']
            : ['required', Rule::in(array_keys(ViewingFeedback::REJECTION_REASONS))];

        $data = $request->validate([
            "feedback.{$viewing->id}.rating" => ['required', 'integer', 'between:1,5'],
            "feedback.{$viewing->id}.comments" => ['nullable', 'string', 'max:2000'],
            "feedback.{$viewing->id}.interested" => ['required', 'boolean'],
            "feedback.{$viewing->id}.reason_category" => $reasonCategoryRules,
        ]);

        $feedbackData = $data['feedback'][$viewing->id];

        DB::transaction(function () use ($feedbackData, $interested, $request, $viewing): void {

            $lockedViewing = Viewing::query()
                ->lockForUpdate()
                ->findOrFail($viewing->id);

            abort_unless(
                in_array($lockedViewing->status, [
                    Viewing::STATUS_SCHEDULED,
                    Viewing::STATUS_CONFIRMED,
                    Viewing::STATUS_COMPLETED,
                ], true),
                403,
                'This viewing cannot be completed.'
            );

            abort_if(
                $lockedViewing->feedback()->exists(),
                403,
                'Feedback has already been recorded.'
            );

            // Complete the viewing only when feedback is submitted.
            if ($lockedViewing->status !== Viewing::STATUS_COMPLETED) {
                $lockedViewing->update([
                    'status' => Viewing::STATUS_COMPLETED,
                    'completed_at' => now(),
                ]);

                AuditLog::create([
                    'actor_id' => Auth::id(),
                    'action' => 'COMPLETE_VIEWING',
                    'entity_type' => 'Viewing',
                    'entity_id' => $lockedViewing->id,
                    'description' => 'Staff '.Auth::user()->name." marked viewing #{$lockedViewing->id} for {$lockedViewing->application->client->full_name} as completed.",
                    'details' => [
                        'application_id' => $lockedViewing->application_id,
                        'completed_at' => $lockedViewing->completed_at->toIso8601String(),
                    ],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }

            // Save feedback.
            $lockedViewing->feedback()->create([
                'rating' => $feedbackData['rating'],
                'comments' => $feedbackData['comments'] ?? null,
                'interested' => $interested,
                'reason_category' => $feedbackData['reason_category'] ?? null,
            ]);

            AuditLog::create([
                'actor_id' => Auth::id(),
                'action' => 'RECORD_VIEWING_FEEDBACK',
                'entity_type' => 'Viewing',
                'entity_id' => $lockedViewing->id,
                'description' => 'Staff '.Auth::user()->name." recorded client feedback for viewing #{$lockedViewing->id}.",
                'details' => [
                    'application_id' => $lockedViewing->application_id,
                    'rating' => $feedbackData['rating'],
                    'interested' => $interested,
                    'reason_category' => $feedbackData['reason_category'] ?? null,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        $viewing->loadMissing('application.property.owner.user');
        $this->notifyUsers(
            [$viewing->application?->property?->owner?->user],
            'Viewing feedback recorded',
            "Feedback has been recorded for a viewing at {$viewing->application?->property?->title}.",
            'viewing_feedback_recorded'
        );

        return redirect()->route('staff.viewings.feedback.show', $viewing)
            ->with('status', 'Viewing completed and client feedback saved.');
    }

    private function authorizeAssignedViewing(Viewing $viewing): void
    {
        $user = Auth::user();
        $staff = $user?->staffProfile;

        abort_unless($staff && $user->branch_id, 403, 'You are not assigned to a branch.');

        $viewing->loadMissing(['application.property', 'application.client']);

        abort_unless(
            (int) $viewing->staff_id === (int) $staff->id
                && (int) $viewing->application->property->branch_id === (int) $user->branch_id,
            404
        );
    }
}
