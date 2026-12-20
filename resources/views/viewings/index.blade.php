@extends($layout)

@section('title', $pageTitle)
@section('activeNav', $activeNav)

@section('content')
@php
    $upcomingViewings = $viewings->filter(fn ($viewing) =>
        in_array($viewing->status, ['scheduled', 'confirmed'], true) && $viewing->scheduled_at->isFuture()
    )->sortBy('scheduled_at')->values();
    $pastViewings = $viewings->reject(fn ($viewing) =>
        in_array($viewing->status, ['scheduled', 'confirmed'], true) && $viewing->scheduled_at->isFuture()
    )->sortByDesc(fn ($viewing) => ($viewing->completed_at ?? $viewing->scheduled_at)->timestamp)->values();
@endphp

<div class="{{ $containerClass }}">
    <div class="mb-4">
        <h1 class="h2 fw-bold mb-2">{{ $pageTitle }}</h1>
        <p class="text-muted-custom mb-0">{{ $pageDescription }}</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <section class="mb-4">
        <h2 class="h4 fw-bold mb-3">Upcoming Viewings</h2>
        @include('viewings.partials.list', [
            'viewings' => $upcomingViewings,
            'rejectionReasons' => $rejectionReasons,
            'showClient' => $showClient,
            'canManageFeedback' => $canManageFeedback,
        ])
    </section>

    <section>
        <h2 class="h4 fw-bold mb-3">Past and Finished</h2>
        @include('viewings.partials.list', [
            'viewings' => $pastViewings,
            'rejectionReasons' => $rejectionReasons,
            'showClient' => $showClient,
            'canManageFeedback' => $canManageFeedback,
        ])
    </section>
</div>
@endsection
