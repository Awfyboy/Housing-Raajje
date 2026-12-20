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
                    <button type="submit" class="btn btn-primary btn-sm">Mark Completed</button>
                </form>
            @elseif ($canManageFeedback && $viewing->status === 'completed' && ! $viewing->feedback)
                @php
                    $feedbackPrefix = 'feedback.'.$viewing->id.'.';
                    $currentInterest = old(
                        $feedbackPrefix.'interested',
                        $viewing->feedback?->interested === null ? '' : (int) $viewing->feedback->interested
                    );
                    $currentReason = old($feedbackPrefix.'reason_category', $viewing->feedback?->reason_category);
                @endphp
                <form method="POST" action="{{ route('staff.viewings.feedback', $viewing) }}" class="border-top pt-3 mt-3">
                    @csrf
                    <h4 class="h6 fw-bold">Record Client Feedback</h4>
                    <p class="small text-muted-custom">Record the client's response on their behalf.</p>

                    <dl class="row g-3 bg-light border rounded-3 p-3 mx-0 mb-3">
                        <div class="col-12 col-md-4">
                            <dt class="eyebrow mb-1">Client</dt>
                            <dd class="fw-semibold mb-0">{{ $viewing->application->client->full_name }}</dd>
                        </div>
                        <div class="col-12 col-md-4">
                            <dt class="eyebrow mb-1">Apartment</dt>
                            <dd class="fw-semibold mb-0">{{ $viewing->application->property->title }}</dd>
                        </div>
                        <div class="col-12 col-md-4">
                            <dt class="eyebrow mb-1">Viewing time</dt>
                            <dd class="fw-semibold mb-0">
                                {{ ($viewing->completed_at ?? $viewing->scheduled_at)->format('d M Y, h:i A') }}
                            </dd>
                        </div>
                    </dl>

                    <label for="viewing-rating-{{ $viewing->id }}" class="form-label">Rating</label>
                    <select id="viewing-rating-{{ $viewing->id }}" name="feedback[{{ $viewing->id }}][rating]" class="form-select mb-2" required>
                        <option value="">Select a rating</option>
                        @for ($rating = 1; $rating <= 5; $rating++)
                            <option value="{{ $rating }}" @selected((string) old($feedbackPrefix.'rating', $viewing->feedback?->rating) === (string) $rating)>
                                {{ $rating }} / 5
                            </option>
                        @endfor
                    </select>
                    @error($feedbackPrefix.'rating')
                        <div class="text-danger small mb-2">{{ $message }}</div>
                    @enderror

                    <label for="viewing-interested-{{ $viewing->id }}" class="form-label">Is the client interested?</label>
                    <select id="viewing-interested-{{ $viewing->id }}" name="feedback[{{ $viewing->id }}][interested]" class="form-select mb-2" required>
                        <option value="">Select an answer</option>
                        <option value="1" @selected((string) $currentInterest === '1')>Yes</option>
                        <option value="0" @selected((string) $currentInterest === '0')>No</option>
                    </select>
                    @error($feedbackPrefix.'interested')
                        <div class="text-danger small mb-2">{{ $message }}</div>
                    @enderror

                    <label for="viewing-reason-{{ $viewing->id }}" class="form-label">Reason for not proceeding</label>
                    <select id="viewing-reason-{{ $viewing->id }}"
                            name="feedback[{{ $viewing->id }}][reason_category]" class="form-select mb-2">
                        <option value="">Select a reason if the client is not interested</option>
                        @foreach ($rejectionReasons as $reason => $label)
                            <option value="{{ $reason }}" @selected($currentReason === $reason)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="small text-muted-custom">Required when the client is not interested.</p>
                    @error($feedbackPrefix.'reason_category')
                        <div class="text-danger small mb-2">{{ $message }}</div>
                    @enderror

                    <label for="viewing-comments-{{ $viewing->id }}" class="form-label">Comments</label>
                    <textarea id="viewing-comments-{{ $viewing->id }}" name="feedback[{{ $viewing->id }}][comments]" rows="3" maxlength="2000"
                              class="form-control mb-2">{{ old($feedbackPrefix.'comments', $viewing->feedback?->comments) }}</textarea>
                    @error($feedbackPrefix.'comments')
                        <div class="text-danger small mb-2">{{ $message }}</div>
                    @enderror

                    <button type="submit" class="btn btn-primary btn-sm">
                        Save Client Feedback
                    </button>
                </form>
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
