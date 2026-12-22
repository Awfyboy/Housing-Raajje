@php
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

@section('title', 'Notifications')

@section('content')
<div class="page-container page-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <p class="eyebrow mb-1">Account</p>
            <h1 class="section-heading mb-0">Notifications</h1>
        </div>
        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn-hr">Mark all as read</button>
            </form>
        @endif
    </div>

    <div class="hr-card">
        @forelse ($notifications as $notification)
            <div class="d-flex justify-content-between gap-3 py-3 border-bottom {{ $notification->read_at ? '' : 'bg-light px-2 rounded' }}">
                <div>
                    <strong>{{ $notification->data['title'] ?? 'Notification' }}</strong>
                    <div class="text-muted small">{{ $notification->data['message'] ?? '' }}</div>
                    <div class="text-muted small mt-1">{{ $notification->created_at->diffForHumans() }}</div>
                </div>
                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Open</button>
                </form>
            </div>
        @empty
            <p class="text-muted mb-0">No notifications yet.</p>
        @endforelse
    </div>

    <div class="mt-3">
        {{ $notifications->links() }}
    </div>
</div>
@endsection
