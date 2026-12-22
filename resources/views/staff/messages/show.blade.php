@extends('staff.layouts.master')

@section('title', 'Conversation')

@section('content')
<div class="page-heading">
    <div class="eyebrow">Communication / Messages</div>
    <h1 class="page-title">{{ $application->property->title }}</h1>
    <p class="page-description">
        {{ $application->client->user->name }} (client) and {{ $application->property->owner->user->name }} (owner). Read only.
    </p>
</div>

<div style="margin-bottom: 1rem;">
    <a href="{{ route('staff.messages.index') }}" class="btn btn-secondary" style="padding: 0.5rem 1rem; font-size: 12px; min-height: 0;">← Back to Messages</a>
</div>

<div class="card">
    @forelse ($messages as $message)
        @php $fromClient = $message->sender_id === $application->client->user_id; @endphp

        <div style="display: flex; flex-direction: column; align-items: {{ $fromClient ? 'flex-start' : 'flex-end' }}; margin-bottom: 1rem;">
            <div style="font-size: 11px; color: #71829e; margin-bottom: 4px;">
                {{ $message->sender->name }} ({{ $fromClient ? 'client' : 'owner' }}) · {{ $message->created_at->format('d M Y, h:i A') }}
            </div>
            <div style="max-width: 75%; padding: 0.75rem 1rem; border-radius: 1rem; white-space: pre-wrap; word-break: break-word; {{ $fromClient ? 'background: #f4f7fb; border: 1px solid #dfe6ef; color: #34445e; border-bottom-left-radius: 0.25rem;' : 'background: #111827; color: #ffffff; border-bottom-right-radius: 0.25rem;' }}">{{ $message->body }}</div>
        </div>
    @empty
        <div style="padding: 2rem; text-align: center; color: #a0aec0;">No messages yet.</div>
    @endforelse
</div>
@endsection