<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Entity\Viewing;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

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
            'showClient' => true,
        ]);
    }
}
