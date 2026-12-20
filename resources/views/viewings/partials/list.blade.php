@forelse ($viewings as $viewing)
    @php
        $statusClass = match ($viewing->status) {
            'confirmed', 'completed' => 'bg-success',
            'scheduled' => 'bg-warning text-dark',
            'cancelled', 'missed' => 'bg-secondary',
            default => 'bg-light text-dark',
        };
    @endphp

    <article class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                <h3 class="h5 fw-bold mb-0">{{ $viewing->application->property->title }}</h3>
                <span class="badge {{ $statusClass }}">{{ ucfirst($viewing->status) }}</span>
            </div>

            <p class="text-muted-custom mb-3">
                {{ $viewing->application->property->address }} ·
                @if ($viewing->completed_at)
                    Viewed {{ $viewing->completed_at->format('D, d M Y · h:i A') }}
                @else
                    Scheduled {{ $viewing->scheduled_at->format('D, d M Y · h:i A') }}
                @endif
            </p>

            @if ($showClient)
                <p class="mb-2"><strong>Client:</strong> {{ $viewing->application->client->full_name }}</p>
            @endif

            <p class="mb-2">
                <strong>Staff:</strong>
                {{ $viewing->staff?->user?->name ?? 'Pending' }}
            </p>

            <p class="mb-2">
                <strong>Application:</strong>
                {{ ucfirst(str_replace('_', ' ', $viewing->application->status)) }}
            </p>

            @if ($viewing->application->reviewed_at)
                <p class="mb-2">
                    <strong>Decision recorded:</strong>
                    {{ $viewing->application->reviewed_at->format('d M Y') }}
                    @if ($viewing->application->reviewer)
                        · {{ $viewing->application->reviewer->name }}
                    @endif
                </p>
            @endif

            @if ($viewing->application->rejection_reason)
                <p class="text-danger mb-2">
                    <strong>Application decision reason:</strong>
                    {{ $viewing->application->rejection_reason }}
                </p>
            @endif

            @if ($viewing->notes)
                <p class="mb-2"><strong>Appointment notes:</strong> {{ $viewing->notes }}</p>
            @endif

            @if ($viewing->feedback)
                <div class="mb-3">
                    <p class="fw-bold mb-1">Client feedback</p>
                    @if ($viewing->feedback->rating !== null)
                        <p class="mb-1"><strong>Rating:</strong> {{ $viewing->feedback->rating }}/5</p>
                    @endif
                    @if ($viewing->feedback->interested !== null)
                        <p class="mb-1">
                            <strong>Interested:</strong>
                            {{ $viewing->feedback->interested ? 'Yes' : 'No' }}
                        </p>
                    @endif
                    @if ($viewing->feedback->reason_category)
                        <p class="mb-1">
                            <strong>Reason:</strong>
                            {{ $rejectionReasons[$viewing->feedback->reason_category] ?? 'Other' }}
                        </p>
                    @endif
                    @if ($viewing->feedback->comments)
                        <p class="mb-0"><strong>Comments:</strong> {{ $viewing->feedback->comments }}</p>
                    @endif
                </div>
            @endif

            @if (
                $canManageFeedback
                    && in_array($viewing->status, ['scheduled', 'confirmed'], true)
            )
                <form method="POST" action="{{ route('staff.viewings.complete', $viewing) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">Record Feedback</button>
                </form>
            @elseif ($canManageFeedback && $viewing->status === 'completed' && ! $viewing->feedback)
                <a href="{{ route('staff.viewings.feedback.show', $viewing) }}" class="btn btn-primary btn-sm">
                    Record Feedback
                </a>
            @elseif ($canManageFeedback && $viewing->status === 'completed' && $viewing->feedback)
                <p class="small text-muted-custom border-top pt-3 mt-3 mb-0">
                    Feedback recorded. This completed viewing is locked.
                </p>
            @endif
        </div>
    </article>
@empty
    <div class="card">
        <div class="card-body text-center text-muted-custom">
            No viewings in this section.
        </div>
    </div>
@endforelse
