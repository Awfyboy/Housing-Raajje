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
                {{ $viewing->scheduled_at->format('D, d M Y · h:i A') }}
            </p>

            @if ($showClient)
                <p class="mb-2"><strong>Client:</strong> {{ $viewing->application->client->full_name }}</p>
            @endif

            <p class="mb-2">
                <strong>Staff:</strong>
                {{ $viewing->staff?->user?->name ?? 'Awaiting staff assignment' }}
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

            @if ($viewing->feedback?->comments)
                <p class="mb-0"><strong>Viewing feedback:</strong> {{ $viewing->feedback->comments }}</p>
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
