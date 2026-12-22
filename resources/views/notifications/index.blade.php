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

    .notifications-mark-all {
        min-height: 44px;
        padding-inline: 1.35rem;
        border-radius: 999px;
        box-shadow: var(--hr-shadow-card, var(--shadow));
        transition: transform .15s ease, box-shadow .15s ease;
    }

    .notifications-mark-all:hover {
        transform: translateY(-1px);
        box-shadow: var(--hr-shadow-panel, var(--shadow));
    }

    .notifications-mark-all:focus-visible {
        outline: 3px solid var(--hr-accent, var(--accent));
        outline-offset: 3px;
    }

    .notifications-list {
        display: grid;
        gap: 1rem;
    }

    .notifications-groups {
        display: grid;
        gap: 1.75rem;
    }

    .notification-group {
        display: grid;
        gap: .75rem;
    }

    .notification-group-title {
        margin: 0;
        color: var(--hr-ink, var(--text-primary));
        font-size: 1rem;
        font-weight: 800;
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
                <button type="submit" class="{{ $usesPortalTheme ? 'btn-hr' : 'btn btn-primary' }} notifications-mark-all">
                    Mark all as read
                </button>
            </form>
        @endif
    </div>

    @if ($newNotifications->isEmpty() && $oldNotifications->isEmpty())
        <div class="notifications-empty">No notifications yet.</div>
    @else
        <div class="notifications-groups">
            @if ($newNotifications->isNotEmpty())
                <section class="notification-group" aria-labelledby="new-notifications-heading">
                    <h2 class="notification-group-title" id="new-notifications-heading">New notifications</h2>
                    <div class="notifications-list">
                        @foreach ($newNotifications as $notification)
                            <article class="notification-entry notification-entry-unread">
                                <h3 class="notification-title">{{ $notification->data['title'] ?? 'Notification' }}</h3>
                                <p class="notification-message">{{ $notification->data['message'] ?? '' }}</p>
                                <time class="notification-time" datetime="{{ $notification->created_at->toIso8601String() }}">
                                    {{ $notification->created_at->diffForHumans() }}
                                </time>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($oldNotifications->isNotEmpty())
                <section class="notification-group" aria-labelledby="old-notifications-heading">
                    <h2 class="notification-group-title" id="old-notifications-heading">Older notifications</h2>
                    <div class="notifications-list">
                        @foreach ($oldNotifications as $notification)
                            <article class="notification-entry">
                                <h3 class="notification-title">{{ $notification->data['title'] ?? 'Notification' }}</h3>
                                <p class="notification-message">{{ $notification->data['message'] ?? '' }}</p>
                                <time class="notification-time" datetime="{{ $notification->created_at->toIso8601String() }}">
                                    {{ $notification->created_at->diffForHumans() }}
                                </time>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    @endif

    <div class="mt-4">
        {{ $notifications->links() }}
    </div>
</div>
@endsection
