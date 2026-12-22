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

    {{-- Flash Messages --}}
    @if (session('success'))
        <div class="alert alert-success mb-4">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger mb-4">{{ session('error') }}</div>
    @endif

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="alert alert-danger mb-4">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Property Image -->
    <div class="hr-card mb-4 p-0" style="overflow:hidden;">
        <img src="{{ $property->image_url }}"
             alt="{{ $property->title }}"
             style="width:100%; max-height:420px; object-fit:cover; display:block;">
    </div>

    <!-- Alerts for Registration Status -->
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

    {{-- Lease Agreement Signing Section --}}
    @if ($lease)
        <div class="hr-card mb-4" style="border-left: 4px solid #b45309; padding: 1.5rem;">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
                <div>
                    <p class="eyebrow mb-1">Lease Agreement · {{ $lease->lease_number }}</p>
                    <h3 class="h5 fw-bold mb-0">
                        @if ($lease->status === 'active')
                            Active Lease
                        @else
                            Lease Ready for Your Signature
                        @endif
                    </h3>
                </div>
                @php
                    $leaseBadge = match ($lease->status) {
                        'active'            => 'background:#e5f5ec; color:#33825a;',
                        'pending_signature' => 'background:#fff6df; color:#b45309;',
                        'draft'             => 'background:#f1f4f8; color:#71829e;',
                        'terminated'        => 'background:#ffdad6; color:#ba1a1a;',
                        default             => 'background:#f1f4f8; color:#71829e;',
                    };
                @endphp
                <span style="font-size:11px; padding:0.3rem 0.7rem; border-radius:50rem; font-weight:700; text-transform:uppercase; {{ $leaseBadge }}">
                    {{ str_replace('_', ' ', $lease->status) }}
                </span>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <p class="eyebrow mb-1">Start Date</p>
                    <div class="fw-bold">{{ optional($lease->start_date)->format('d M Y') }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <p class="eyebrow mb-1">End Date</p>
                    <div class="fw-bold">{{ optional($lease->end_date)->format('d M Y') }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <p class="eyebrow mb-1">Monthly Rent</p>
                    <div class="fw-bold">MVR {{ number_format((float) $lease->monthly_rent, 2) }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <p class="eyebrow mb-1">Deposit / Advance</p>
                    <div class="fw-bold">
                        MVR {{ number_format((float) $lease->security_deposit, 0) }} /
                        MVR {{ number_format((float) $lease->advance_payment, 0) }}
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <p class="eyebrow mb-1">Client (Tenant)</p>
                    <div class="fw-bold">{{ $lease->client->user->name ?? '—' }}</div>
                    <div class="small text-muted-custom">{{ $lease->client->user->email ?? '' }}</div>
                </div>
                <div class="col-12 col-md-6">
                    <p class="eyebrow mb-1">Client Signature</p>
                    @if ($lease->client_signed_at)
                        <div class="fw-bold text-success">
                            Signed on {{ $lease->client_signed_at->format('d M Y, H:i') }}
                        </div>
                    @else
                        <div class="fw-bold text-warning">Awaiting client signature</div>
                    @endif
                </div>
            </div>

            @if (in_array($lease->status, ['pending_signature', 'draft']))
                @if (! $lease->owner_signed_at)
                    <hr class="my-3">
                    @php
                        $advancePayment = $lease->payments->firstWhere('payment_type', 'advance');
                        $upfrontPayment = $advancePayment ?? $lease->payments->first();
                        $defaultDueDate = $upfrontPayment?->due_date?->format('Y-m-d')
                            ?? optional($lease->start_date)->format('Y-m-d');
                    @endphp

                    <form method="POST" action="{{ route('owner.leases.sign', $lease) }}">
                        @csrf
                        <div class="row g-3 align-items-end">
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold small">
                                    Confirm / Adjust Upfront Payment Due Date (Advance &amp; Deposit)
                                </label>
                                <input type="date" name="payment_due_date" class="form-control"
                                    value="{{ old('payment_due_date', $defaultDueDate) }}">
                                <div class="form-text small text-muted-custom mt-1">
                                    Only affects the one-time Advance &amp; Deposit due dates. Recurring monthly rent keeps its schedule.
                                </div>
                                @error('payment_due_date')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <button type="submit" class="btn-hr">
                                    Sign Lease Agreement
                                </button>
                            </div>
                        </div>
                    </form>
                @else
                    <div class="alert alert-success mb-0 py-2">
                        You signed this lease on <strong>{{ $lease->owner_signed_at->format('d M Y, H:i') }}</strong>.
                        @if ($lease->client_signed_at)
                            Client has also signed — awaiting staff final activation.
                        @else
                            Waiting for the client to sign.
                        @endif
                    </div>
                @endif
            @elseif ($lease->status === 'active')
                <div class="alert alert-success mb-0 py-2">
                    Lease is active until <strong>{{ optional($lease->end_date)->format('d M Y') }}</strong>.
                </div>
            @endif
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
                    @forelse ($viewingReasonStats ?? [] as $stat)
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
                    @forelse ($viewingTimeline ?? [] as $viewing)
                        <article class="border-bottom pb-3 mb-3">
                            <p class="eyebrow mb-1">
                                {{ \Carbon\Carbon::parse($viewing->completed_at ?? $viewing->scheduled_at)->format('d M Y, h:i A') }}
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

                    @if (method_exists($viewingTimeline, 'hasPages') && $viewingTimeline->hasPages())
                        <div class="mt-3">{{ $viewingTimeline->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>
@endsection