@extends('client.layouts.master')

@section('title', 'Conversation')
@section('activeNav', 'messages')

@push('styles')
<style>
    .thread-panel {
        background: var(--hr-surface);
        border: 1px solid var(--hr-border);
        border-radius: 1rem;
        padding: 1.5rem;
    }
    .bubble {
        max-width: 75%;
        padding: 0.75rem 1rem;
        border-radius: 1rem;
        white-space: pre-wrap;
        word-break: break-word;
    }
    .bubble-mine {
        background: var(--hr-primary);
        color: #fff;
        border-bottom-right-radius: 0.25rem;
    }
    .bubble-theirs {
        background: #fff;
        border: 1px solid var(--hr-border);
        border-bottom-left-radius: 0.25rem;
    }
</style>
@endpush

@section('content')
<div class="container-xxl px-3 px-lg-4 py-5">

    <div class="mb-4">
        <a href="{{ route('client.messages.index') }}" class="btn btn-hr px-4 py-2 rounded-pill fw-bold" style="font-size: 0.875rem;">
            ← Back to Messages
        </a>
    </div>

    <div class="mb-4">
        <p class="eyebrow mb-1">Owner: {{ $application->property->owner->user->name }}</p>
        <h1 class="section-heading mb-0">{{ $application->property->title }}</h1>
        <p class="text-muted-custom mt-2 mb-0">Staff can see this conversation.</p>
    </div>

    <div class="thread-panel">
        @forelse($messages as $message)
            @php $mine = $message->sender_id === auth()->id(); @endphp

            <div class="d-flex flex-column {{ $mine ? 'align-items-end' : 'align-items-start' }} mb-3">
                <div class="small text-muted-custom mb-1">
                    {{ $mine ? 'You' : $message->sender->name }} · {{ $message->created_at->format('d M Y, h:i A') }}
                </div>
                <div class="bubble {{ $mine ? 'bubble-mine' : 'bubble-theirs' }}">{{ $message->body }}</div>
            </div>
        @empty
            <div class="text-center py-4">
                <span class="material-symbols-outlined fs-1 text-muted-custom" style="display: block; opacity: 0.5;">chat</span>
                <p class="text-muted-custom mb-0">No messages yet.</p>
            </div>
        @endforelse
    </div>

    <form method="POST" action="{{ route('client.messages.store', $application) }}" class="mt-4">
        @csrf

        <label for="body" class="form-label fw-bold small">Your message</label>
        <textarea id="body" name="body" rows="3" maxlength="2000" required
                  class="form-control @error('body') is-invalid @enderror"
                  placeholder="Write a message to {{ $application->property->owner->user->name }}">{{ old('body') }}</textarea>

        @error('body')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        <button type="submit" class="btn btn-hr mt-3">Send message</button>
    </form>
</div>
@endsection