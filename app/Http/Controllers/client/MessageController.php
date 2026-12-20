<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;

class MessageController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $client = $user->clientProfile;

        abort_unless($client, 403, 'You do not have a Client profile.');

        $threads = $client->applications()
            ->with(['property.owner.user', 'latestMessage'])
            // number of messages sent to this client that they haven't opened yet
            ->withCount(['messages as unread_count' => fn ($q) =>
                $q->where('receiver_id', $user->id)->whereNull('read_at')])
            // newest conversation first, applications without messages go last
            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at')
            ->orderByDesc('submitted_at')
            ->paginate(10);

        return view('client.messages.index', compact('threads'));
    }
}