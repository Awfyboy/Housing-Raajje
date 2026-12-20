<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $branchId = auth()->user()->branch_id;

        $threads = Application::query()
            ->with(['property.owner.user', 'client.user', 'latestMessage.sender'])
            // only conversations that exist, not applications nobody has written about
            ->has('messages')
            // only properties in this staff member's branch, a staff member with no branch gets nothing
            ->when($branchId,
                fn ($q) => $q->whereHas('property', fn ($p) => $p->where('branch_id', $branchId)),
                fn ($q) => $q->whereRaw('1 = 0'))
            // search by property title, client name or owner name
            ->when($request->input('search'), function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->whereHas('property', fn ($p) => $p->where('title', 'like', "%{$search}%"))
                        ->orWhereHas('client.user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('property.owner.user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->withCount('messages')
            // conversations with the newest message first
            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at')
            ->paginate(10)
            ->withQueryString();

        return view('staff.messages.index', compact('threads'));
    }
}