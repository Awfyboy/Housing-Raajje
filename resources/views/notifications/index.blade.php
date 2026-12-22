@php
    $usesPortalTheme = in_array(auth()->user()->role->value, ['property_owner', 'client'], true);
    $layout = match (auth()->user()->role->value) {
        'property_owner' => 'owner.layouts.master',
        'client' => 'client.layouts.master',
        'staff' => 'staff.layouts.master',
        'receptionist' => 'receptionist.layouts.master',
        'branch_manager' => 'branch-manager.layouts.master',
        default => 'admin.layouts.master',
    };
@endphp

@extends($layout)

@push('styles')
<style>
    .notifications-shell {
        max-width: 960px;
        margin-inline: auto;
    }

    .portal-notifications {
        margin-top: 1.5rem;
    }

    .dashboard-notifications {
        padding-block: 0;
    }

    .notifications-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .notifications-list {
        display: grid;
        gap: 1rem;
    }

    .notification-entry {
        padding: 1.1rem 1.25rem;
        border: 1px solid var(--hr-border, var(--border));
        border-radius: var(--hr-radius-md, var(--radius));
        background: var(--hr-surface, var(--surface));
        box-shadow: var(--hr-shadow-card, var(--shadow));
    }

    .notification-entry-unread {
        border-inline-start: 4px solid var(--hr-primary-accent, var(--accent));
    }

    .notification-title {
        margin: 0;
        color: var(--hr-ink, var(--text-primary));
        font-size: 1rem;
        font-weight: 800;
    }

    .notification-message {
        margin: .35rem 0 0;
        color: var(--hr-muted, var(--text-muted));
        line-height: 1.6;
    }

    .notification-time {
        display: block;
        margin-top: .55rem;
        color: var(--hr-muted, var(--text-muted));
        font-size: .8rem;
    }

    .notifications-empty {
        padding: 1.5rem;
        border: 1px dashed var(--hr-border, var(--border));
        border-radius: var(--hr-radius-md, var(--radius));
        color: var(--hr-muted, var(--text-muted));
        text-align: center;
    }
</style>
@endpush

@section('title', 'Notifications')

@section('content')
<div class="notifications-shell {{ $usesPortalTheme ? 'page-container page-content portal-notifications' : 'dashboard-notifications' }}">
    <div class="notifications-header {{ $usesPortalTheme ? '' : 'page-heading' }}">
        <div>
            <h1 class="{{ $usesPortalTheme ? 'section-heading' : 'page-title' }}">Notifications</h1>
        </div>
        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="{{ $usesPortalTheme ? 'btn-hr' : 'btn btn-primary' }}">Mark all as read</button>
            </form>
        @endif
    </div>

    <div class="notifications-list">
        @forelse ($notifications as $notification)
            <article class="notification-entry {{ $notification->read_at ? '' : 'notification-entry-unread' }}">
                <div>
                    <h2 class="notification-title">{{ $notification->data['title'] ?? 'Notification' }}</h2>
                    <p class="notification-message">{{ $notification->data['message'] ?? '' }}</p>
                    <time class="notification-time" datetime="{{ $notification->created_at->toIso8601String() }}">
                        {{ $notification->created_at->diffForHumans() }}
                    </time>
                </div>
            </article>
        @empty
            <div class="notifications-empty">No notifications yet.</div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $notifications->links() }}
    </div>
</div>
@endsection
