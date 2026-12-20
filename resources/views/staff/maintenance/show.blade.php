@extends('staff.layouts.master')

@section('title', $maintenance->title)

@section('content')
<div class="page-heading">
    <div class="mb-3">
        <a href="{{ route('staff.maintenance.index') }}" class="btn btn-secondary px-3 py-2 rounded-pill fw-bold" style="font-size: 0.875rem;">
            ← Back to Maintenance
        </a>
    </div>
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mt-2">
        <div>
            <p class="eyebrow mb-1">Maintenance Request #{{ $maintenance->id }}</p>
            <h1 class="page-title mb-0">{{ $maintenance->title }}</h1>
            <p class="text-muted-custom mt-2 mb-0">
                Reported {{ optional($maintenance->reported_at)->diffForHumans() }} by {{ $maintenance->reporter->name ?? '—' }}
            </p>
        </div>
        @php
            $statusStyle = match ($maintenance->status) {
                'open'     => 'background:#fff6df; color:#b45309;',
                'resolved' => 'background:#e5f5ec; color:#33825a;',
                default    => 'background:#f1f4f8; color:#71829e;',
            };
        @endphp
        <span class="status" style="{{ $statusStyle }}">{{ $maintenance->status }}</span>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success mb-4">{{ session('status') }}</div>
@endif

{{-- Request details --}}
<div class="card mb-4">
    <div class="card-heading">
        <div class="card-title">Request details</div>
        @php
            $priorityStyle = match ($maintenance->priority) {
                'urgent' => 'background:#ffdad6; color:#ba1a1a;',
                'high'   => 'background:#fff6df; color:#b45309;',
                'medium' => 'background:#f1f4f8; color:#4a5568;',
                'low'    => 'background:#e5f5ec; color:#33825a;',
                default  => 'background:#f1f4f8; color:#71829e;',
            };
        @endphp
        <span class="status" style="{{ $priorityStyle }}">Priority: {{ $maintenance->priority }}</span>
    </div>

    <dl style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px 24px; margin: 0;">
        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Property</dt>
            <dd style="margin: 4px 0 0; font-weight: 700;">{{ $maintenance->property->title ?? 'Deleted Property' }}</dd>
            <dd style="margin: 2px 0 0; font-size: 12px; color: #71829e;">
                {{ $maintenance->property->location ?? '' }} · {{ $maintenance->property->address ?? '' }}
            </dd>
        </div>

        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Owner</dt>
            <dd style="margin: 4px 0 0; font-weight: 700;">{{ $maintenance->property->owner->user->name ?? '—' }}</dd>
            <dd style="margin: 2px 0 0; font-size: 12px; color: #71829e;">
                {{ $maintenance->property->owner->user->email ?? '' }}
            </dd>
        </div>

        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Reported by</dt>
            <dd style="margin: 4px 0 0; font-weight: 700;">{{ $maintenance->reporter->name ?? '—' }}</dd>
            <dd style="margin: 2px 0 0; font-size: 12px; color: #71829e;">
                {{ optional($maintenance->reported_at)->format('d M Y, H:i') }}
            </dd>
        </div>

        <div>
            <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Assigned staff</dt>
            <dd style="margin: 4px 0 0; font-weight: 700;">
                {{ $maintenance->assignedStaff->user->name ?? 'Unassigned' }}
            </dd>
            @if ($maintenance->assignedStaff ?? null)
                <dd style="margin: 2px 0 0; font-size: 12px; color: #71829e;">
                    {{ $maintenance->assignedStaff->employee_number }}
                </dd>
            @endif
        </div>

        @if ($maintenance->lease)
            <div>
                <dt style="font-size: 11px; color: #71829e; text-transform: uppercase; font-weight: 800;">Linked lease</dt>
                <dd style="margin: 4px 0 0; font-weight: 700;">{{ $maintenance->lease->lease_number }}</dd>
                <dd style="margin: 2px 0 0; font-size: 12px; color: #71829e;">
                    Tenant: {{ $maintenance->lease->client->user->name ?? '—' }}
                </dd>
            </div>
        @endif
    </dl>

    <hr style="margin: 20px 0; border: 0; border-top: 1px solid var(--border, #eee5da);">

    <div class="card-title" style="margin-bottom: 8px;">Description</div>
    <p style="margin: 0; color: var(--text-body, #4a5568); line-height: 1.7; white-space: pre-line;">{{ $maintenance->description }}</p>
</div>

{{-- Resolution / resolve action --}}
@if ($maintenance->status === 'resolved')
    <div class="card mb-4" style="border-left: 4px solid #33825a;">
        <div class="card-heading">
            <div class="card-title">Resolution</div>
            <span style="font-size: 12px; color: #71829e;">
                Resolved {{ optional($maintenance->resolved_at)->format('d M Y, H:i') }}
            </span>
        </div>
        <p style="margin: 0; color: var(--text-body, #4a5568); line-height: 1.7; white-space: pre-line;">
            {{ $maintenance->resolution_notes ?? 'No notes provided.' }}
        </p>

        <form method="POST" action="{{ route('staff.maintenance.reopen', $maintenance) }}" style="margin-top: 16px;">
            @csrf
            <button type="submit" class="btn btn-secondary" onclick="return confirm('Reopen this maintenance request?')">
                Reopen Request
            </button>
        </form>
    </div>
@else
    <div class="card mb-4" style="border-left: 4px solid #b45309;">
        <div class="card-heading">
            <div class="card-title">Mark as resolved</div>
        </div>
        <p style="margin: 0 0 12px; color: #71829e; font-size: 12px;">
            Add resolution notes so the owner and the reporting user know what was done.
            After resolving, return to the support ticket and reply: <em>“We have requested a maintenance check from the Owner.”</em>
        </p>

        <form method="POST" action="{{ route('staff.maintenance.resolve', $maintenance) }}">
            @csrf
            <textarea name="resolution_notes" class="form-control" rows="4" required
                      placeholder="What was done to resolve the issue?"></textarea>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Mark as Resolved</button>
            </div>
        </form>
    </div>
@endif
@endsection