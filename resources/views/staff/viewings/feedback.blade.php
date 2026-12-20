
@extends('staff.layouts.master')

@section('title', 'Viewing Feedback')
@section('activeNav', 'viewings')

@section('content')
<div class="page-heading">
    <a href="{{ route('staff.viewings.index') }}" class="btn btn-secondary mb-3">
        <span class="material-symbols-outlined">arrow_back</span>
        Back to Viewing Schedule
    </a>

    <p class="eyebrow mb-1">VIEWING MANAGEMENT</p>
    <h1 class="page-title">Record Client Feedback</h1>
    <p class="page-description">
        Review the viewing details and record the client's experience.
    </p>
</div>

@if (session('status'))
    <div class="alert alert-success mb-4">{{ session('status') }}</div>
@endif

{{-- Viewing overview --}}
<section class="card mb-4">
    <div class="card-heading d-flex justify-content-between align-items-start">
        <div>
            <div class="card-title">Viewing Overview</div>
            <div class="card-subtitle">
                {{ $viewing->application->property->address }}
            </div>
        </div>

        <span class="status status-success">
            <span class="material-symbols-outlined" style="font-size: 16px;">check_circle</span>
            Completed
        </span>
    </div>

    <div class="row g-4 mt-3">
        <div class="col-md-4">
            <div class="viewing-detail">
                <div class="eyebrow">Client</div>
                <div class="viewing-detail-value">
                    {{ $viewing->application->client->full_name }}
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="viewing-detail">
                <div class="eyebrow">Apartment</div>
                <div class="viewing-detail-value">
                    {{ $viewing->application->property->title }}
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="viewing-detail">
                <div class="eyebrow">Viewing Date & Time</div>
                <div class="viewing-detail-value">
                    {{ ($viewing->completed_at ?? $viewing->scheduled_at)->format('d M Y, h:i A') }}
                </div>
            </div>
        </div>
    </div>
</section>


{{-- Feedback section --}}
<section class="card">
    <div class="card-heading">
        <div>
            <div class="card-title">Client Feedback</div>
            <div class="card-subtitle">
                Capture the client's opinion and interest in the property.
            </div>
        </div>
    </div>

    @if ($viewing->feedback)
        <div class="alert alert-success d-flex align-items-center gap-2 mb-4">
            <span class="material-symbols-outlined">verified</span>
            <div>
                <strong>Feedback recorded</strong>
                <div class="small">This completed viewing is locked and cannot be edited.</div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="p-4 rounded-3 border h-100">
                    <div class="eyebrow mb-3">CLIENT RATING</div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="material-symbols-outlined text-warning">star</span>
                        <strong>{{ $viewing->feedback->rating }} / 5</strong>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="p-4 rounded-3 border h-100">
                    <div class="eyebrow mb-3">CLIENT INTEREST</div>
                    <strong>
                        {{ $viewing->feedback->interested ? 'Interested' : 'Not interested' }}
                    </strong>
                </div>
            </div>

            @if ($viewing->feedback->reason_category)
                <div class="col-12">
                    <div class="p-4 rounded-3 border">
                        <div class="eyebrow mb-3">REASON FOR NOT PROCEEDING</div>
                        <strong>
                            {{ $rejectionReasons[$viewing->feedback->reason_category] ?? 'Other' }}
                        </strong>
                    </div>
                </div>
            @endif

            <div class="col-12">
                <div class="p-4 rounded-3 border">
                    <div class="eyebrow mb-3">ADDITIONAL COMMENTS</div>
                    <div style="white-space: pre-wrap;">{{ $viewing->feedback->comments ?: 'No comments recorded.' }}</div>
                </div>
            </div>
        </div>
    @else
        @php
            $feedbackPrefix = 'feedback.'.$viewing->id.'.';
            $currentInterest = old($feedbackPrefix.'interested', '');
        @endphp

        <form method="POST"
              action="{{ route('staff.viewings.feedback', $viewing) }}"
              class="feedback-form">
            @csrf

            <div class="row g-4 gy-4">
                {{-- Rating --}}
                <div class="col-md-6">
                    <label for="viewing-rating" class="form-label fw-semibold">
                        Client Rating <span class="text-danger">*</span>
                    </label>

                    <select
                        id="viewing-rating"
                        name="feedback[{{ $viewing->id }}][rating]"
                        class="form-select @error($feedbackPrefix.'rating') is-invalid @enderror"
                        required
                    >
                        <option value="">Select a rating</option>
                        @for ($rating = 1; $rating <= 5; $rating++)
                            <option value="{{ $rating }}"
                                @selected((string) old($feedbackPrefix.'rating') === (string) $rating)>
                                {{ $rating }} / 5 {{ $rating === 5 ? '— Excellent' : ($rating === 1 ? '— Poor' : '') }}
                            </option>
                        @endfor
                    </select>

                    @error($feedbackPrefix.'rating')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Interest --}}
                <div class="col-md-6">
                    <label for="viewing-interested" class="form-label fw-semibold">
                        Client Interest <span class="text-danger">*</span>
                    </label>

                    <select
                        id="viewing-interested"
                        name="feedback[{{ $viewing->id }}][interested]"
                        class="form-select @error($feedbackPrefix.'interested') is-invalid @enderror"
                        required
                    >
                        <option value="">Select an answer</option>
                        <option value="1" @selected((string) $currentInterest === '1')>
                            Interested
                        </option>
                        <option value="0" @selected((string) $currentInterest === '0')>
                            Not interested
                        </option>
                    </select>

                    @error($feedbackPrefix.'interested')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Rejection reason --}}
                <div class="col-12" id="reason-wrapper">
                    <label for="viewing-reason" class="form-label fw-semibold">
                        Reason for Not Proceeding
                    </label>

                    <select
                        id="viewing-reason"
                        name="feedback[{{ $viewing->id }}][reason_category]"
                        class="form-select @error($feedbackPrefix.'reason_category') is-invalid @enderror"
                    >
                        <option value="">Select a reason</option>
                        @foreach ($rejectionReasons as $reason => $label)
                            <option value="{{ $reason }}"
                                @selected(old($feedbackPrefix.'reason_category') === $reason)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>

                    @error($feedbackPrefix.'reason_category')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <div class="form-text">
                        Select a reason if the client is not interested.
                    </div>
                </div>

                {{-- Comments --}}
                <div class="col-12">
                    <label for="viewing-comments" class="form-label fw-semibold">
                        Additional Comments
                    </label>

                    <textarea
                        id="viewing-comments"
                        name="feedback[{{ $viewing->id }}][comments]"
                        rows="4"
                        maxlength="2000"
                        class="form-control @error($feedbackPrefix.'comments') is-invalid @enderror"
                        placeholder="Record any additional feedback from the client..."
                    >{{ old($feedbackPrefix.'comments') }}</textarea>

                    @error($feedbackPrefix.'comments')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <hr class="my-4">

            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-primary">
                    <span class="material-symbols-outlined">save</span>
                    Save Client Feedback
                </button>
            </div>
        </form>
    @endif
</section>

<style>
    .viewing-info .eyebrow {
        margin-bottom: 12px;
    }

    .viewing-info .info-value {
        line-height: 1.6;
    }

    .viewing-feedback-form .form-label {
        margin-bottom: 12px;
    }

    .viewing-feedback-form .form-text {
        margin-top: 9px;
    }

    .viewing-feedback-form .form-select,
    .viewing-feedback-form .form-control {
        padding: 12px 14px;
    }
    
    .viewing-detail {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
        padding: 16px;
        background: #f8f9fa;
        border-radius: 8px;
        min-height: 30px;
    }

    .viewing-detail .eyebrow {
        margin: 0;
        font-size: 11px;
        font-weight: 600;
        color: #6c757d;
        text-transform: uppercase;
        letter-spacing: 0.6px;
    }

    .viewing-detail-value {
        font-size: 15px;
        font-weight: 600;
        color: #212529;
        line-height: 1.5;
    }

    .feedback-form .form-label {
        display: block;
        width: 100%;
        margin-bottom: 10px;
        font-weight: 600;
    }

    .feedback-form .form-select,
    .feedback-form .form-control {
        display: block;
        width: 100%;
        padding: 12px 14px;
    }

    .feedback-form .form-text {
        display: block;
        margin-top: 8px;
    }

    .feedback-form .col-md-6,
    .feedback-form .col-12 {
        display: flex;
        flex-direction: column;
        align-items: stretch;
    }
</style>

@if (!$viewing->feedback)
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const interest = document.getElementById('viewing-interested');
            const reasonWrapper = document.getElementById('reason-wrapper');
            const reason = document.getElementById('viewing-reason');

            function toggleReason() {
                const notInterested = interest.value === '0';

                reasonWrapper.style.display = notInterested ? '' : 'none';

                if (!notInterested) {
                    reason.value = '';
                }
            }

            interest.addEventListener('change', toggleReason);
            toggleReason();
        });
    </script>
@endif
@endsection
