@extends('staff.layouts.master')

@section('title', 'Property Registrations')

@section('content')
<div class="page-heading">
    <div class="eyebrow">Management</div>
    <h1 class="page-title">Property Registrations</h1>
    <p class="page-description">Review and verify new property submissions.</p>
</div>

@if (session('status'))
    <div class="alert alert-success mb-4">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger mb-4">{{ session('error') }}</div>
@endif

<div class="card">
    <div class="card-heading">
        <h2 class="card-title">Verification Queue</h2>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="border-bottom: 1px solid #dfe6ef;">
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Property</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Owner</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Submitted</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($registrations as $registration)
                    <tr style="border-bottom: 1px solid #f1f4f8;">
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="display:flex; gap:12px; align-items:center;">
                                <img src="{{ $registration->property->image_url }}"
                                     alt="{{ $registration->property->title }}"
                                     style="width:64px; height:48px; object-fit:cover; border-radius:6px; flex-shrink:0; background:#e3cdb8;">
                                <div>
                                    <div style="font-weight: 600; color: #151e32;">{{ $registration->property->title }}</div>
                                    <div style="font-size: 11px; color: #71829e;">{{ $registration->property->address }}</div>
                                </div>
                            </div>
                        </td>
                        <td style="padding: 0.6rem 0.75rem; color: #4a5568;">
                            {{ $registration->property->owner->user->name ?? 'Unknown' }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem; font-size: 11px; color: #71829e;">
                            {{ optional($registration->submitted_at)->format('d M Y') }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem;">
                            <div style="display: flex; gap: 0.4rem;">
                                <a href="{{ route('staff.properties.show', ['property' => $registration->property, 'from' => 'registrations']) }}" class="btn btn-primary" style="padding: 0.3rem 0.6rem; font-size: 10px;">
                                    Review
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="padding: 2rem; text-align: center; color: #a0aec0;">
                            No pending registrations. The queue is clear!
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection