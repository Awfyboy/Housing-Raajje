@extends('owner.layouts.master')

@section('title', 'Messages')
@section('activeNav', 'messages')

@push('styles')
<style>
    .thread-card {
        background: var(--hr-surface);
        border: 1px solid var(--hr-border);
        border-radius: 1rem;
        padding: 1.25rem 1.5rem;
    }
    .unread-badge {
        min-width: 1.5rem;
        padding: 0.25rem 0.5rem;
        border-radius: 50rem;
        background: var(--hr-primary);
        color: #fff;
        font-size: 0.7rem;
        font-weight: 800;
        text-align: center;
    }
</style>
@endpush

@section('content')
<div class="page-container page-content">

    <div class="mb-4">
        <p class="eyebrow mb-2">Communication</p>
        <h1 class="section-heading mb-0">Messages</h1>
        <p class="text-muted-custom mt-2 mb-0">Talk to clients who applied for your properties about viewings, furnishing and contract details. Staff oversee these conversations.</p>
    </div>

    <div class="row g-3">
        @forelse($threads as $thread)
            <div class="col-12">
                <div class="thread-card">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <p class="eyebrow mb-1">Client: {{ $thread->client->full_name }}</p>
                            <h3 class="h5 fw-bold mb-0">{{ $thread->property->title }}</h3>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            @if($thread->unread_count > 0)
                                <span class="unread-badge">{{ $thread->unread_count }} new</span>
                            @endif
                            @if($thread->latestMessage)
                                <span class="small text-muted-custom">{{ $thread->latestMessage->created_at->diffForHumans() }}</span>
                            @endif
                        </div>
                    </div>

                    <p class="mt-3 mb-0 {{ $thread->unread_count > 0 ? 'fw-bold' : 'text-muted-custom' }}">
                        @if($thread->latestMessage)
                            {{ $thread->latestMessage->sender_id === auth()->id() ? 'You: ' : '' }}{{ \Illuminate\Support\Str::limit($thread->latestMessage->body, 100) }}
                        @else
                            No messages yet.
                        @endif
                    </p>

                    <a href="{{ route('owner.messages.show', $thread) }}" class="btn-hr mt-3">Open conversation</a>
                </div>
            </div>
        @empty
            <div class="col-12 text-center py-5">
                <h3 class="h5 fw-bold">No conversations yet</h3>
                <p class="text-muted-custom">When a client applies for one of your properties, you can message them here.</p>
            </div>
        @endforelse
    </div>

    @if($threads->hasPages())
        <div class="mt-4 d-flex justify-content-center">
            {{ $threads->links() }}
        </div>
    @endif
</div>
@endsection