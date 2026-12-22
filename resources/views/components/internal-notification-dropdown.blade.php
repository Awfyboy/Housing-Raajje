@php
    $unreadNotifications = auth()->user()->unreadNotifications()->latest()->take(5)->get();
    $unreadCount = auth()->user()->unreadNotifications()->count();
@endphp

<style>
    .notification-flyout {
        position: relative;
    }

    .notification-flyout > summary {
        position: relative;
        list-style: none;
        cursor: pointer;
    }

    .notification-flyout > summary::-webkit-details-marker {
        display: none;
    }

    .notification-dot {
        position: absolute;
        top: 6px;
        right: 6px;
        width: 9px;
        height: 9px;
        border: 2px solid var(--surface, var(--hr-ink, #271c17));
        border-radius: 50%;
        background: var(--danger, var(--hr-accent, #e3cdb8));
    }

    .notification-flyout .material-symbols-outlined {
        font-family: 'Material Symbols Outlined';
        font-style: normal;
        font-weight: normal;
        line-height: 1;
        letter-spacing: normal;
        text-transform: none;
        white-space: nowrap;
        word-wrap: normal;
        direction: ltr;
        font-feature-settings: 'liga';
        -webkit-font-feature-settings: 'liga';
    }

    .notification-flyout-panel {
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        z-index: 1100;
        width: 340px;
        max-width: calc(100vw - 32px);
        padding: 14px;
        border: 1px solid var(--border, var(--hr-border, #e7ddd1));
        border-radius: var(--radius, var(--hr-radius-md, 12px));
        background: var(--surface, var(--hr-surface, #fffdf8));
        box-shadow: 0 12px 30px rgba(20, 35, 60, .16);
    }

    .notification-flyout-heading {
        margin: 0 0 10px;
        color: var(--text-primary, var(--hr-ink, #271c17));
        font-size: 14px;
        font-weight: 800;
    }

    .notification-flyout-list {
        display: grid;
        gap: 6px;
        max-height: 360px;
        overflow-y: auto;
    }

    .notification-flyout-item {
        display: block;
        width: 100%;
        padding: 10px;
        border: 0;
        border-radius: 8px;
        background: var(--surface-soft, var(--hr-surface-subtle, var(--hr-background, #f4efe6)));
        color: var(--text-body, var(--hr-text, #2f2924));
        text-align: left;
    }

    .notification-flyout-item:hover {
        background: var(--surface-input, var(--hr-surface-input, #eee5da));
    }

    .notification-flyout-title,
    .notification-flyout-message,
    .notification-flyout-time {
        display: block;
    }

    .notification-flyout-title {
        color: var(--text-primary, var(--hr-ink, #271c17));
        font-weight: 800;
    }

    .notification-flyout-message,
    .notification-flyout-time {
        margin-top: 3px;
        color: var(--text-muted, var(--hr-muted, #786f67));
        font-size: 12px;
        line-height: 1.5;
    }

    .notification-flyout-empty {
        padding: 10px;
        color: var(--text-muted, var(--hr-muted, #786f67));
        font-size: 13px;
    }

    .notification-flyout-footer {
        display: block;
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px solid var(--border, var(--hr-border, #e7ddd1));
        color: var(--primary, var(--hr-primary, #432d24));
        font-size: 12px;
        font-weight: 800;
        text-align: center;
        text-decoration: none;
    }

    .notification-flyout-footer:hover {
        text-decoration: none;
    }
</style>

<details class="notification-flyout">
    <summary class="icon-button" aria-label="Notifications">
        <span class="material-symbols-outlined">notifications</span>
        @if ($unreadCount > 0)
            <span class="notification-dot"></span>
        @endif
    </summary>
    <div class="notification-flyout-panel">
        <h2 class="notification-flyout-heading">New notifications</h2>
        @if ($unreadNotifications->isNotEmpty())
            <div class="notification-flyout-list">
                @foreach ($unreadNotifications as $notification)
                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                        @csrf
                        <button type="submit" class="notification-flyout-item">
                            <span class="notification-flyout-title">{{ $notification->data['title'] ?? 'Notification' }}</span>
                            <span class="notification-flyout-message">{{ $notification->data['message'] ?? '' }}</span>
                            <span class="notification-flyout-time">{{ $notification->created_at->diffForHumans() }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
        @else
            <div class="notification-flyout-empty">You're all caught up.</div>
        @endif
        <a class="notification-flyout-footer" href="{{ route('notifications.index') }}">View all notifications</a>
    </div>
</details>
