<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Entity\Application;
use App\Models\Entity\Message;
use Illuminate\Http\Request;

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
            ->withCount(['messages as unread_count' => fn ($q) => $q->where('receiver_id', $user->id)->whereNull('read_at')])
            // newest conversation first, applications without messages go last
            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at')
            ->orderByDesc('submitted_at')
            ->paginate(10);

        return view('client.messages.index', compact('threads'));
    }

    // show message history, oldest first
    public function show(Application $application)
    {
        $user = auth()->user();

        // only the client who applied and the property's owner can open this thread
        abort_unless($application->hasParticipant($user), 403, 'You are not part of this conversation.');

        $application->load(['property.owner.user']);

        // chronological order, the id breaks ties between messages sent in the same second
        $messages = $application->messages()
            ->with('sender')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        // messages sent to this user are now read
        $application->messages()
            ->where('receiver_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return view('client.messages.show', compact('application', 'messages'));
    }

    public function store(Request $request, Application $application)
    {
        $user = auth()->user();

        // only the client who applied and the property's owner can post in this thread
        abort_unless($application->hasParticipant($user), 403, 'You are not part of this conversation.');

        $data = $request->validate(
            ['body' => ['required', 'string', 'max:2000']],
            [],
            ['body' => 'message']
        );

        Message::create([
            'sender_id' => $user->id,
            'receiver_id' => $application->otherParticipantId($user),
            'application_id' => $application->id,
            'lease_id' => $application->lease?->id,
            'body' => $data['body'],
        ]);

        $application->loadMissing(['client.user', 'property.owner.user']);
        $this->notifyUsers(
            [$application->client?->user, $application->property?->owner?->user],
            'New message',
            "You received a new message about {$application->property?->title}.",
            'conversation_message'
        );

        return redirect()->route('client.messages.show', $application);
    }
}
