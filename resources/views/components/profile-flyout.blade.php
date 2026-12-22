@php
    $profileName = auth()->user()?->name ?? 'Account';
    $profileInitials = collect(preg_split('/\s+/', trim($profileName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->implode('') ?: 'U';
@endphp

<style>
    .account-flyout {
        position: relative;
    }

    .account-flyout > summary {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 4px 10px 4px 4px;
        border: 1px solid transparent;
        border-radius: 9999px;
        background: transparent;
        color: var(--text-primary, var(--hr-background, #fffdf8));
        cursor: pointer;
        list-style: none;
        transition: background 0.2s, border-color 0.2s;
    }

    .account-flyout > summary::-webkit-details-marker {
        display: none;
    }

    .account-flyout > summary:hover,
    .account-flyout[open] > summary {
        border-color: var(--border, var(--hr-border-dark, transparent));
        background: var(--surface-soft, rgba(255, 253, 248, 0.08));
    }

    .account-flyout-avatar {
        display: inline-grid;
        flex-shrink: 0;
        place-items: center;
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: var(--primary, var(--hr-accent, #e3cdb8));
        color: var(--accent, var(--hr-ink, #271c17));
        font-size: 12px;
        font-weight: 800;
        letter-spacing: 0.02em;
    }

    .account-flyout-name {
        max-width: 140px;
        overflow: hidden;
        color: inherit;
        font-size: 12px;
        font-weight: 700;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .account-flyout > summary .material-symbols-outlined {
        color: var(--text-muted, var(--hr-text-light, var(--hr-accent, var(--hr-muted, #786f67))));
        font-family: 'Material Symbols Outlined';
        font-size: 18px;
        font-style: normal;
        font-weight: normal;
        line-height: 1;
        font-feature-settings: 'liga';
        -webkit-font-feature-settings: 'liga';
    }

    .account-flyout-panel {
        position: absolute;
        top: calc(100% + 8px);
        right: 0;
        z-index: 60;
        min-width: 210px;
        padding: 6px;
        border: 1px solid var(--border, var(--hr-border, #e7ddd1));
        border-radius: 10px;
        background: var(--surface, var(--hr-surface, #fffdf8));
        box-shadow: 0 12px 30px rgba(20, 35, 60, 0.12);
    }

    .account-flyout-item {
        display: flex;
        align-items: center;
        gap: 10px;
        width: 100%;
        padding: 9px 10px;
        border: 0;
        border-radius: 6px;
        background: transparent;
        color: var(--text-body, var(--hr-text, #2f2924));
        font-size: 12px;
        font-weight: 600;
        text-align: left;
        text-decoration: none;
        cursor: pointer;
        transition: background 0.15s, color 0.15s;
    }

    .account-flyout-item:hover {
        background: var(--surface-soft, var(--hr-surface-subtle, var(--hr-background, #f4efe6)));
        color: var(--text-primary, var(--hr-ink, #271c17));
    }

    .account-flyout-item .material-symbols-outlined {
        color: var(--text-muted, var(--hr-muted, #786f67));
        font-family: 'Material Symbols Outlined';
        font-size: 17px;
        font-style: normal;
        font-weight: normal;
        line-height: 1;
        font-feature-settings: 'liga';
        -webkit-font-feature-settings: 'liga';
    }

    .account-flyout-divider {
        height: 1px;
        margin: 6px 4px;
        background: var(--border, var(--hr-border, #e7ddd1));
    }

    .account-flyout-item-danger {
        color: var(--danger, var(--hr-danger, #ba1a1a));
    }

    .account-flyout-item-danger:hover {
        background: var(--danger-bg, var(--hr-danger-bg, rgba(186, 26, 26, 0.1)));
        color: var(--danger, var(--hr-danger, #ba1a1a));
    }

    .account-flyout-item-danger .material-symbols-outlined {
        color: inherit;
    }
</style>

<details class="account-flyout">
    <summary aria-label="Account menu">
        <span class="account-flyout-avatar">{{ $profileInitials }}</span>
        <span class="account-flyout-name">{{ $profileName }}</span>
        <span class="material-symbols-outlined" aria-hidden="true">expand_more</span>
    </summary>

    <div class="account-flyout-panel" role="menu">
        <a href="{{ route('profile.edit') }}" class="account-flyout-item" role="menuitem">
            <span class="material-symbols-outlined" aria-hidden="true">person</span>
            My profile
        </a>

        <div class="account-flyout-divider"></div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="account-flyout-item account-flyout-item-danger" role="menuitem">
                <span class="material-symbols-outlined" aria-hidden="true">logout</span>
                Log out
            </button>
        </form>
    </div>
</details>
