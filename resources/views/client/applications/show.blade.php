@extends('client.layouts.master')

@section('title', 'Application Details')
@section('activeNav', 'home')

@section('content')
<div class="container-xxl px-3 px-lg-4 py-5">
    {{-- Back Button--}}
    <div class="mb-4">
        <a href="{{ route('client.applications.index') }}" class="btn btn-hr px-4 py-2 rounded-pill fw-bold" style="font-size: 0.875rem;">
            ← Back to Applications
        </a>
    </div>
        <h1 class="section-heading mb-0">Application Details</h1>
    </div>

    @if(session('success'))
        <div class="alert alert-success mb-4">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger mb-4">{{ session('error') }}</div>
    @endif

    <div class="row g-4">
        {{-- Left: Application Summary --}}
        <div class="col-12 col-lg-8">
            <div class="card p-4 mb-4" style="border: 1px solid var(--hr-border); border-radius: 1rem; background: var(--hr-surface);">
                <div class="d-flex justify-content-between align-items-start mb-3 gap-2 flex-wrap">
                    <div>
                        <p class="eyebrow mb-1">{{ ucfirst($application->property->property_type) }} · {{ $application->property->location }}</p>
                        <h2 class="h4 fw-bold mb-1">{{ $application->property->title }}</h2>
                        <p class="text-muted-custom small mb-0">{{ $application->property->address }}</p>
                    </div>
                    @php
                        $statusClass = match ($application->status) {
                            'pending' => 'background: #fff6df; color: #b45309;',
                            'under_review' => 'background: #e7f1ff; color: #0a58ca;',
                            'approved' => 'background: #e5f5ec; color: #33825a;',
                            'rejected' => 'background: #ffdad6; color: #ba1a1a;',
                            'withdrawn' => 'background: #f1f4f8; color: #71829e;',
                            default => 'background: #f1f4f8; color: #71829e;',
                        };
                    @endphp
                    <span style="padding: 0.35rem 0.75rem; border-radius: 50rem; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; {{ $statusClass }}">
                        {{ str_replace('_', ' ', $application->status) }}
                    </span>
                </div>

                <hr class="my-4">

                <h4 class="h6 fw-bold mb-3">Your Application</h4>
                <div class="row g-3">
                    <div class="col-6 col-md-4">
                        <p class="small text-muted-custom mb-1">Submitted</p>
                        <p class="fw-bold mb-0">{{ $application->submitted_at->format('d M Y, H:i') }}</p>
                    </div>
                    <div class="col-6 col-md-4">
                        <p class="small text-muted-custom mb-1">Status</p>
                        <p class="fw-bold mb-0">{{ ucfirst(str_replace('_', ' ', $application->status)) }}</p>
                    </div>
                    <div class="col-6 col-md-4">
                        <p class="small text-muted-custom mb-1">Property Rent</p>
                        <p class="fw-bold mb-0">MVR {{ number_format($application->property->monthly_rent, 0) }}/mo</p>
                    </div>
                </div>

                @if($application->message)
                    <hr class="my-4">
                    <h4 class="h6 fw-bold mb-2">Your Message</h4>
                    <p class="text-muted-custom mb-0">{{ $application->message }}</p>
                @endif

                @if($application->status === 'rejected' && $application->rejection_reason)
                    <hr class="my-4">
                    <div class="alert alert-danger mb-0">
                        <h4 class="h6 fw-bold mb-1">Rejection Reason</h4>
                        <p class="mb-0">{{ $application->rejection_reason }}</p>
                    </div>
                @endif
            </div>

            {{-- Property Details --}}
            <div class="card p-4" style="border: 1px solid var(--hr-border); border-radius: 1rem; background: var(--hr-surface);">
                <h4 class="h6 fw-bold mb-3">Property Details</h4>
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <p class="small text-muted-custom mb-1">Bedrooms</p>
                        <p class="fw-bold mb-0">{{ $application->property->bedrooms }}</p>
                    </div>
                    <div class="col-6 col-md-3">
                        <p class="small text-muted-custom mb-1">Bathrooms</p>
                        <p class="fw-bold mb-0">{{ $application->property->bathrooms ?? '-' }}</p>
                    </div>
                    <div class="col-6 col-md-3">
                        <p class="small text-muted-custom mb-1">Managed by</p>
                        <p class="fw-bold mb-0">{{ $application->property->branch->name ?? 'Housing 4 Raajje' }}</p>
                    </div>
                    <div class="col-6 col-md-3">
                        <p class="small text-muted-custom mb-1">Owner</p>
                        <p class="fw-bold mb-0">{{ $application->property->owner->user->name ?? 'Verified Owner' }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right: Actions --}}
        <div class="col-12 col-lg-4">
            <div class="card p-4" style="border: 1px solid var(--hr-border); border-radius: 1rem; background: var(--hr-surface);">
                <h4 class="h6 fw-bold mb-3">Actions</h4>

                <div class="d-grid gap-2">
                    <a href="{{ route('client.properties.show', $application->property) }}" class="btn btn-outline-secondary py-3">
                        View Property
                    </a>

                    @if(in_array($application->status, ['pending', 'under_review']))
                        <form action="{{ route('client.applications.withdraw', $application) }}" method="POST" onsubmit="return confirm('Withdraw this application?');">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger py-3 w-100">
                                Withdraw Application
                            </button>
                        </form>
                    @endif
                </div>

                <hr class="my-4">

                <p class="small text-muted-custom mb-0">
                    Our staff will review your application and update the status. You'll see any changes here.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection