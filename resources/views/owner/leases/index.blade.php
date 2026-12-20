@extends('owner.layouts.master')

@section('title', 'My Leases')
@section('activeNav', 'leases')

@section('content')
<div class="page-container page-content">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <p class="eyebrow mb-2">Tenancies</p>
            <h1 class="section-heading mb-0">My Leases</h1>
            <p class="text-muted-custom mb-0 mt-1">
                Active, pending and ended lease agreements across your properties.
            </p>
        </div>
    </div>

    {{-- Status filter pills (mirrors the properties page) --}}
    <div class="d-flex flex-wrap gap-2 mb-4">
        @php
            $currentStatus = request()->query('status');
            $activeClass   = 'btn-dark';
            $inactiveClass = 'btn-light border';
        @endphp

        <a href="{{ route('owner.leases.index') }}"
           class="btn btn-sm rounded-pill px-3 {{ ! $currentStatus ? $activeClass : $inactiveClass }}">
            All Leases
        </a>
        <a href="{{ route('owner.leases.index', ['status' => 'active']) }}"
           class="btn btn-sm rounded-pill px-3 {{ $currentStatus === 'active' ? $activeClass : $inactiveClass }}">
            Active
        </a>
        <a href="{{ route('owner.leases.index', ['status' => 'pending_signature']) }}"
           class="btn btn-sm rounded-pill px-3 {{ $currentStatus === 'pending_signature' ? $activeClass : $inactiveClass }}">
            Pending Signature
        </a>
        <a href="{{ route('owner.leases.index', ['status' => 'draft']) }}"
           class="btn btn-sm rounded-pill px-3 {{ $currentStatus === 'draft' ? $activeClass : $inactiveClass }}">
            Draft
        </a>
        <a href="{{ route('owner.leases.index', ['status' => 'terminated']) }}"
           class="btn btn-sm rounded-pill px-3 {{ $currentStatus === 'terminated' ? $activeClass : $inactiveClass }}">
            Terminated
        </a>
    </div>

    <div class="row g-4">
        @forelse($leases as $lease)
            @php
                $leasePaid    = (float) $lease->payments->where('status', 'paid')->sum('amount');
                $leasePending = (float) $lease->payments->whereIn('status', ['pending', 'overdue'])->sum('amount');

                $statusClass = match($lease->status) {
                    'active'            => 'text-success',
                    'pending_signature' => 'text-warning',
                    'terminated'        => 'text-danger',
                    'draft'             => 'text-muted',
                    default             => 'text-muted',
                };
            @endphp

            <div class="col-12 col-md-6 col-lg-4">
                <article class="hr-card h-100 d-flex flex-column p-0" style="overflow:hidden;">
                    <div style="height:180px; width:100%; overflow:hidden; position:relative;">
                        <img
                            src="{{ $lease->property->image_url ?? asset(\App\Models\Entity\Property::DEFAULT_IMAGES[0]) }}"
                            alt="{{ $lease->property->title ?? 'Property' }}"
                            style="width:100%; height:100%; object-fit:cover; display:block;"
                        >
                        <span class="image-reference">{{ $lease->lease_number }}</span>
                    </div>

                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="eyebrow">{{ ucfirst($lease->property->property_type ?? 'property') }}</span>
                            <span class="small fw-bold {{ $statusClass }}" style="text-transform: uppercase;">
                                {{ str_replace('_', ' ', $lease->status) }}
                            </span>
                        </div>

                        <h3 class="fs-5 fw-bold mb-2">{{ $lease->property->title ?? 'Deleted Property' }}</h3>

                        <p class="small text-muted-custom mb-1">
                            <span class="material-symbols-outlined fs-6 align-middle">person</span>
                            {{ $lease->client->user->name ?? 'Unknown Tenant' }}
                        </p>
                        <p class="small text-muted-custom mb-3">
                            <span class="material-symbols-outlined fs-6 align-middle">pin_drop</span>
                            {{ $lease->property->location ?? '—' }}
                        </p>

                        <div class="mt-auto pt-3 border-top">
                            <div class="d-flex justify-content-between mb-1">
                                <small class="text-muted-custom">Monthly Rent</small>
                                <strong>MVR {{ number_format((float) $lease->monthly_rent, 2) }}</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <small class="text-muted-custom">Paid</small>
                                <span class="text-success fw-bold" style="font-size:13px;">
                                    MVR {{ number_format($leasePaid, 2) }}
                                </span>
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <small class="text-muted-custom">Pending</small>
                                <span class="text-warning fw-bold" style="font-size:13px;">
                                    MVR {{ number_format($leasePending, 2) }}
                                </span>
                            </div>

                            <a href="{{ route('owner.leases.show', $lease) }}" class="text-link-hr">
                                View Lease <span class="material-symbols-outlined">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                </article>
            </div>
        @empty
            <div class="col-12 text-center py-5">
                <span class="material-symbols-outlined fs-1 text-muted-custom mb-3">description</span>
                <h3 class="h5 fw-bold">No leases found</h3>
                <p class="text-muted-custom">
                    Lease agreements will appear here once they are created for your properties.
                </p>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $leases->links() }}
    </div>
</div>
@endsection