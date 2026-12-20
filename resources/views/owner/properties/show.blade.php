@extends('owner.layouts.master')

@section('title', $property->title)
@section('activeNav', 'properties')

@section('content')
<div class="page-container page-content">
    <div class="mb-4">
        <a href="{{ route('owner.properties.index') }}" class="text-link-hr mb-3">
            <span class="material-symbols-outlined fs-6">arrow_back</span> Back to Properties
        </a>
        <div class="d-flex justify-content-between align-items-end mt-2">
            <div>
                <p class="eyebrow mb-1">{{ ucfirst($property->property_type) }} · {{ $property->location }}</p>
                <h1 class="section-heading mb-0">{{ $property->title }}</h1>
            </div>
            <span class="badge bg-secondary text-uppercase p-2">{{ $property->status }}</span>
        </div>
    </div>

    <!-- Property Image -->
    <div class="hr-card mb-4 p-0" style="overflow:hidden;">
        <img src="{{ $property->image_url }}"
             alt="{{ $property->title }}"
             style="width:100%; max-height:420px; object-fit:cover; display:block;">
    </div>

    <!-- Alerts -->
    @php
        $latestReg = $property->registrations->sortByDesc('submitted_at')->first();
    @endphp

    @if($latestReg && $latestReg->status === 'rejected')
        <div class="alert alert-danger mb-4">
            <h5 class="alert-heading fw-bold">Registration Rejected</h5>
            <p class="mb-3">Reason: {{ $latestReg->rejection_reason ?? 'No reason provided.' }}</p>

            <div class="d-flex gap-2">
                <a href="{{ route('owner.properties.edit', $property) }}" class="btn btn-sm btn-dark fw-bold">
                    Edit & Resubmit
                </a>
                <form action="{{ route('owner.properties.destroy', $property) }}" method="POST" onsubmit="return confirm('Are you sure you want to permanently delete this property?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger fw-bold">Delete Property</button>
                </form>
            </div>
        </div>
    @elseif($property->status === 'pending')
        <div class="alert alert-warning mb-4">
            <h5 class="alert-heading fw-bold">Pending Approval</h5>
            <p class="mb-0">This property is currently under review.</p>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-12 col-md-8">
            <div class="hr-card">
                <h3 class="hr-card-title mb-3">Property Details</h3>
                <p class="text-muted-custom">{{ $property->description ?? 'No description provided.' }}</p>

                <hr class="my-4">

                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <p class="eyebrow mb-1">Rent</p>
                        <div class="fw-bold">MVR {{ number_format($property->monthly_rent, 2) }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <p class="eyebrow mb-1">Bedrooms</p>
                        <div class="fw-bold">{{ $property->bedrooms }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <p class="eyebrow mb-1">Bathrooms</p>
                        <div class="fw-bold">{{ $property->bathrooms ?? '-' }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <p class="eyebrow mb-1">Branch</p>
                        <div class="fw-bold">{{ $property->branch->name ?? '-' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="hr-card">
                <h3 class="hr-card-title mb-3">Location</h3>
                <p class="small mb-1 fw-bold">{{ $property->address }}</p>
                <p class="small text-muted-custom">{{ $property->location }}</p>
            </div>
        </div>
    </div>

    <section class="mt-4" aria-labelledby="viewing-insights-heading">
        <div class="d-flex justify-content-between align-items-end mb-3">
            <div>
                <p class="eyebrow mb-1">Apartment Viewing &amp; Lead Management</p>
                <h2 id="viewing-insights-heading" class="section-heading mb-0">Viewing insights</h2>
            </div>
            <span class="badge bg-primary p-2">Total escorted viewings: {{ $totalViewings }}</span>
        </div>

        <div class="row g-4">
            <div class="col-12 col-lg-5">
                <div class="hr-card h-100">
                    <h3 class="hr-card-title mb-3">Reasons clients did not proceed</h3>
                    <p class="small text-muted-custom">Percentages are based on all completed, staff-escorted viewings.</p>
                    @forelse ($viewingReasonStats as $stat)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between gap-3 small mb-1">
                                <span>{{ $stat['label'] }}</span>
                                <span class="fw-bold">{{ $stat['percentage'] }}% ({{ $stat['count'] }})</span>
                            </div>
                            <div class="progress" role="progressbar"
                                 aria-label="{{ $stat['label'] }}"
                                 aria-valuenow="{{ $stat['percentage'] }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: {{ $stat['percentage'] }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted-custom mb-0">No categorized feedback has been recorded yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="col-12 col-lg-7">
                <div class="hr-card">
                    <h3 class="hr-card-title mb-3">Anonymized viewing timeline</h3>
                    @forelse ($viewingTimeline as $viewing)
                        <article class="border-bottom pb-3 mb-3">
                            <p class="eyebrow mb-1">
                                {{ ($viewing->completed_at ?? $viewing->scheduled_at)->format('d M Y, h:i A') }}
                            </p>
                            @if ($viewing->feedback?->reason_category)
                                <p class="mb-1">
                                    <strong>Reason:</strong>
                                    {{ \App\Models\Entity\ViewingFeedback::REJECTION_REASONS[$viewing->feedback->reason_category] ?? 'Other' }}
                                </p>
                            @endif
                            @if ($viewing->feedback?->comments)
                                <p class="text-muted-custom mb-0">
                                    <strong>Staff notes:</strong> {{ $viewing->feedback->comments }}
                                </p>
                            @else
                                <p class="text-muted-custom mb-0">No staff notes recorded.</p>
                            @endif
                        </article>
                    @empty
                        <p class="text-muted-custom mb-0">There are no completed viewings for this property yet.</p>
                    @endforelse

                    @if ($viewingTimeline->hasPages())
                        <div class="mt-3">{{ $viewingTimeline->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>
@endsection