@extends($layout)

@section('title', $isCustomer ? 'My Inquiries' : 'Support Tickets')
@section('activeNav', $isCustomer ? 'inquiries' : 'support')
@include('support-tickets.styles')

@section('content')
    <div class="support-page{{ $isCustomer ? ' support-page-customer' : '' }}">
        <header class="support-header">
            <div>
                <h1 class="support-title">{{ $isCustomer ? 'My Inquiries' : 'Support Tickets' }}</h1>
                <div class="support-subtitle">
                    {{ $isCustomer ? 'Follow your inquiries and continue the conversation with our team.' : 'Review and manage inquiries assigned to your area.' }}
                </div>
            </div>
            @if ($isCustomer)
                <a class="support-button" href="{{ route($routePrefix.'.create') }}">New inquiry</a>
            @endif
        </header>

        @if (session('success'))
            <div class="support-flash" role="status">{{ session('success') }}</div>
        @endif

        <section class="support-panel">
            <div class="support-table-wrap">
                <table class="support-table">
                    <thead>
                        <tr>
                            <th>Ticket</th>
                            @unless ($isCustomer)
                                <th>Submitted by</th>
                            @endunless
                            <th>Branch</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tickets as $ticket)
                            <tr>
                                <td>
                                    <a class="support-link" href="{{ route($routePrefix.'.show', $ticket) }}">
                                        #{{ $ticket->id }} · {{ $ticket->subject }}
                                    </a>
                                    @if ($ticket->assignee)
                                        <div class="support-muted">Assigned to {{ $ticket->assignee->name }}</div>
                                    @endif
                                </td>
                                @unless ($isCustomer)
                                    <td>{{ $ticket->user->name }}</td>
                                @endunless
                                <td>{{ $ticket->branch->name }}</td>
                                <td><span class="support-badge">{{ $ticket->priority }}</span></td>
                                <td><span class="support-badge status-{{ $ticket->status }}">{{ str_replace('_', ' ', $ticket->status) }}</span></td>
                                <td>{{ $ticket->updated_at->format('M j, Y g:i A') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isCustomer ? 5 : 6 }}" class="support-muted">
                                    {{ $isCustomer ? 'You have not submitted any inquiries yet.' : 'There are no support tickets in your queue.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($tickets->hasPages())
                <div style="margin-top: 16px;">{{ $tickets->links() }}</div>
            @endif
        </section>
    </div>
@endsection
