<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Entity\Viewing;
use App\Models\Entity\ViewingFeedback;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ViewingController extends Controller
{
    public function index(): View
    {
        $owner = Auth::user()->ownerProfile;

        abort_unless($owner, 403, 'You do not have an Owner profile.');

        $viewings = Viewing::query()
            ->with(['application.property', 'application.client', 'application.reviewer', 'staff.user', 'feedback'])
            ->whereHas('application.property', fn (Builder $query) => $query->where('owner_id', $owner->id))
            ->orderByDesc('scheduled_at')
            ->get();

        return view('viewings.index', [
            'layout' => 'owner.layouts.master',
            'activeNav' => 'viewings',
            'pageTitle' => 'Property Viewings',
            'pageDescription' => 'Track appointments for your properties and their application outcomes.',
            'containerClass' => 'page-container page-content',
            'viewings' => $viewings,
            'rejectionReasons' => ViewingFeedback::REJECTION_REASONS,
            'showClient' => true,
            'canManageFeedback' => false,
        ]);
    }
}
