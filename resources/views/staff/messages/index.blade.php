@extends('staff.layouts.master')

@section('title', 'Messages')

@section('content')
<div class="page-heading">
    <div class="eyebrow">Communication</div>
    <h1 class="page-title">Messages</h1>
    <p class="page-description">Conversations between clients and property owners in your branch. You can read them, but not reply.</p>
</div>

<div class="card">
    <div class="card-heading" style="flex-wrap: wrap;">
        <h2 class="card-title">Conversations</h2>

        <form method="GET" action="{{ route('staff.messages.index') }}" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search property, client or owner..."
                   style="padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #ddd; min-width: 240px;">

            <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 12px;">Search</button>

            @if (request()->filled('search'))
                <a href="{{ route('staff.messages.index') }}" class="btn btn-secondary" style="padding: 0.5rem 1rem; font-size: 12px;">Clear</a>
            @endif
        </form>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="border-bottom: 1px solid #dfe6ef;">
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Property</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Client</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Owner</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Messages</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Latest</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($threads as $thread)
                    <tr style="border-bottom: 1px solid #f1f4f8;">
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="font-weight: 600; color: #151e32;">{{ $thread->property->title }}</div>
                            <div style="font-size: 11px; color: #71829e;">{{ $thread->property->address }}</div>
                        </td>
                        <td style="padding: 0.6rem 0.75rem; font-weight: 600; color: #151e32;">{{ $thread->client->user->name }}</td>
                        <td style="padding: 0.6rem 0.75rem; font-weight: 600; color: #151e32;">{{ $thread->property->owner->user->name }}</td>
                        <td style="padding: 0.6rem 0.75rem; color: #4a5568;">{{ $thread->messages_count }}</td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="color: #4a5568;">{{ $thread->latestMessage->sender->name }}: {{ \Illuminate\Support\Str::limit($thread->latestMessage->body, 60) }}</div>
                            <div style="font-size: 11px; color: #71829e;">{{ $thread->latestMessage->created_at->diffForHumans() }}</div>
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <a href="{{ route('staff.messages.show', $thread) }}" class="btn btn-secondary" style="padding: 0.3rem 0.6rem; font-size: 10px; min-height: 0;">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding: 2rem; text-align: center; color: #a0aec0;">
                            No conversations found in your branch.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 16px; font-size: 12px;">
        <div style="color: #a0aec0;">
            @if ($threads->total() > 0)
                Showing {{ $threads->firstItem() }}–{{ $threads->lastItem() }} of {{ $threads->total() }}
            @else
                Showing 0 of 0
            @endif
        </div>

        <div style="display: flex; gap: 0.25rem; align-items: center;">
            @if ($threads->onFirstPage())
                <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">« Prev</span>
            @else
                <a href="{{ $threads->previousPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">« Prev</a>
            @endif

            <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #111827;">{{ $threads->currentPage() }}</span>

            @if ($threads->hasMorePages())
                <a href="{{ $threads->nextPageUrl() }}" style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #111827; color: #fff; text-decoration: none;">Next »</a>
            @else
                <span style="padding: 0.4rem 0.75rem; border-radius: 0.375rem; background: #f1f4f8; color: #ccc;">Next »</span>
            @endif
        </div>
    </div>
</div>
@endsection