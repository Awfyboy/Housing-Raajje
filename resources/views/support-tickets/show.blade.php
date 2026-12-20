@extends($layout)

@section('title', 'Ticket #'.$ticket->id)
@section('activeNav', $isCustomer ? 'inquiries' : 'support')
@include('support-tickets.styles')

@section('content')
    <div class="support-page{{ $isCustomer ? ' support-page-customer' : '' }}">
        <header class="support-header">
            <div>
                <a class="support-link" href="{{ route($routePrefix.'.index') }}">← Back to tickets</a>
                <h1 class="support-title" style="margin-top: 12px;">{{ $ticket->subject }}</h1>
                <div class="support-subtitle">Ticket #{{ $ticket->id }} · Opened {{ $ticket->created_at->format('M j, Y g:i A') }}</div>
            </div>
            <div class="support-actions">
                <span class="support-badge">{{ $ticket->priority }} priority</span>
                <span class="support-badge status-{{ $ticket->status }}">{{ str_replace('_', ' ', $ticket->status) }}</span>
            </div>
        </header>

        @if (session('success'))
            <div class="support-flash" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="support-error-box" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <section class="support-card">
            <h2 style="margin-top: 0;">Inquiry details</h2>
            <div class="support-meta-grid">
                <div><span class="support-meta-label">Submitted by</span>{{ $ticket->user->name }}</div>
                <div><span class="support-meta-label">Branch</span>{{ $ticket->branch->name }}</div>
                <div><span class="support-meta-label">Category</span>{{ $ticket->category }}</div>
                <div><span class="support-meta-label">Assigned to</span>{{ $ticket->assignee?->name ?? 'Receptionist inbox' }}</div>
                @if ($ticket->property)
                    <div><span class="support-meta-label">Property</span>{{ $ticket->property->title }}</div>
                @endif
                @if ($ticket->escalated_to_role)
                    <div><span class="support-meta-label">Escalated to</span>{{ str_replace('_', ' ', $ticket->escalated_to_role) }}</div>
                @endif
            </div>
            <hr>
            <p class="support-description">{{ $ticket->description }}</p>
        </section>

        <section class="support-card">
            <h2 style="margin-top: 0;">Conversation</h2>
            @forelse ($ticket->messages as $message)
                <article class="support-message">
                    <div class="support-message-heading">
                        <strong>{{ $message->sender->name }}</strong>
                        <span class="support-muted">{{ $message->created_at->format('M j, Y g:i A') }}</span>
                    </div>
                    <div class="support-description">{{ $message->message }}</div>
                </article>
            @empty
                <p class="support-muted">There are no replies yet.</p>
            @endforelse

            @if ($canReply)
                <form method="POST" action="{{ route($routePrefix.'.reply', $ticket) }}" style="margin-top: 18px;">
                    @csrf
                    <div class="support-field">
                        <label for="message">Write a reply</label>
                        <textarea id="message" name="message" maxlength="10000" required>{{ old('message') }}</textarea>
                    </div>
                    <button class="support-button" type="submit" style="margin-top: 10px;">Send reply</button>
                </form>
            @elseif ($ticket->status === \App\Models\SupportTicket::STATUS_RESOLVED)
                <p class="support-muted">This inquiry is resolved. Reopen it if you still need help.</p>
            @elseif ($ticket->status === \App\Models\SupportTicket::STATUS_CLOSED)
                <p class="support-muted">This inquiry is closed.</p>
            @endif
        </section>

        @if ($canAssign || $canManageStatus || $canReopen)
            <section class="support-card">
                <h2 style="margin-top: 0;">Ticket actions</h2>
                <div class="support-actions">
                    @if ($canAssign)
                        <form method="POST" action="{{ route($routePrefix.'.assign', $ticket) }}" class="support-field">
                            @csrf
                            <label for="assigned_to">Assign or escalate to</label>
                            <select id="assigned_to" name="assigned_to" required>
                                <option value="">Select a staff member</option>
                                @foreach ($assignableUsers as $assignableUser)
                                    <option value="{{ $assignableUser->id }}" @selected($ticket->assigned_to == $assignableUser->id)>
                                        {{ $assignableUser->name }} — {{ $assignableUser->role->label() }}
                                    </option>
                                @endforeach
                            </select>
                            <button class="support-button support-button-secondary" type="submit">Update assignment</button>
                        </form>
                    @endif

                    @if ($canManageStatus)
                        <form method="POST" action="{{ route($routePrefix.'.status', $ticket) }}" class="support-field">
                            @csrf
                            <label for="status">Update status</label>
                            <select id="status" name="status" required>
                                @if ($ticket->status === \App\Models\SupportTicket::STATUS_RESOLVED)
                                    <option value="closed">Closed</option>
                                @else
                                    <option value="in_progress">In progress</option>
                                    <option value="resolved">Resolved</option>
                                @endif
                            </select>
                            <button class="support-button" type="submit">Save status</button>
                        </form>
                    @endif

                    @if ($canReopen)
                        <form method="POST" action="{{ route($routePrefix.'.reopen', $ticket) }}">
                            @csrf
                            <button class="support-button support-button-secondary" type="submit">Reopen inquiry</button>
                        </form>
                    @endif
                </div>
            </section>
        @endif

        <section class="support-card">
            <h2 style="margin-top: 0;">Activity history</h2>
            <ol class="support-timeline">
                @foreach ($ticket->histories as $history)
                    <li>
                        <strong>{{ str_replace('_', ' ', ucfirst($history->action)) }}</strong>
                        @if ($history->description)
                            <div>{{ $history->description }}</div>
                        @endif
                        <div class="support-muted">
                            {{ $history->performer?->name ?? 'System' }} · {{ $history->created_at->format('M j, Y g:i A') }}
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
@endsection
