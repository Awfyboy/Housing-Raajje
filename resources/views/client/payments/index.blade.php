@extends('client.layouts.master')

@section('title', 'My Leases & Payments')
@section('activeNav', 'payments')

@section('content')
<div class="container-xxl px-3 px-lg-4 py-4 py-lg-5">

    <div class="mb-4">
        <p class="eyebrow mb-2">Rental Operations</p>
        <h1 class="section-heading mb-1">Leased Properties &amp; Payments</h1>
        <p class="text-muted-custom mb-0">View your active leases, payment schedules, and submit payment references.</p>
    </div>

    @if (session('success'))
        <div class="alert alert-success mb-4">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger mb-4">{{ session('error') }}</div>
    @endif

    <div class="row g-4">
        @forelse($leases as $lease)
            @php
                $pendingCount = $lease->payments->whereIn('display_status', ['pending', 'overdue'])->count();
                $paidCount = $lease->payments->where('status', 'paid')->count();
                $overdueCount = $lease->payments->where('display_status', 'overdue')->count();
            @endphp
            <div class="col-12 col-lg-6">
                <article class="card h-100" style="border-radius:1rem; overflow:hidden;">
                    <div style="height:180px; overflow:hidden;">
                        <img src="{{ $lease->property->image_url ?? asset(\App\Models\Entity\Property::DEFAULT_IMAGES[0]) }}"
                             alt="{{ $lease->property->title ?? 'Leased Property' }}"
                             style="width:100%; height:100%; object-fit:cover; display:block;">
                    </div>
                    <div class="p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <p class="eyebrow mb-1">{{ $lease->lease_number }}</p>
                                <h3 class="h5 fw-bold mb-1">{{ $lease->property->title ?? 'Leased Property' }}</h3>
                                <p class="small text-muted-custom mb-0">
                                    {{ $lease->property->address ?? '' }} · {{ $lease->property->location ?? '' }}
                                </p>
                            </div>
                            <span class="badge bg-success">Active</span>
                        </div>

                        <div class="row g-2 my-3 small">
                            <div class="col-6">
                                <span class="detail-label d-block">Period</span>
                                <strong>{{ optional($lease->start_date)->format('d M Y') }} – {{ optional($lease->end_date)->format('d M Y') }}</strong>
                            </div>
                            <div class="col-6">
                                <span class="detail-label d-block">Monthly Rent</span>
                                <strong>MVR {{ number_format((float) $lease->monthly_rent, 2) }}</strong>
                            </div>
                        </div>

                        <div class="d-flex gap-2 flex-wrap mb-3 small">
                            <span class="badge bg-light text-dark">Paid: {{ $paidCount }}</span>
                            <span class="badge bg-light text-dark">Pending: {{ $pendingCount }}</span>
                            @if($overdueCount > 0)
                                <span class="badge bg-danger">Overdue: {{ $overdueCount }}</span>
                            @endif
                        </div>

                        <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                            <span class="small text-muted-custom">Lease active</span>
                            <a href="{{ route('client.payments.show', $lease) }}" class="btn btn-hr px-3 py-2" style="font-size:0.85rem;">
                                View Lease &amp; Pay →
                            </a>
                        </div>
                    </div>
                </article>
            </div>
        @empty
            <div class="col-12 text-center py-5">
                <h3 class="h5 fw-bold">No active leases yet</h3>
                <p class="text-muted-custom">Once your application is approved and lease is activated, your leased property will appear here.</p>
                <a href="{{ route('client.properties.index') }}" class="btn btn-hr mt-2">Browse Properties</a>
            </div>
        @endforelse
    </div>
</div>
@endsection