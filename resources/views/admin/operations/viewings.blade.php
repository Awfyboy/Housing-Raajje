@extends('admin.layouts.master')

@section('title', 'Viewings')

@push('styles')
<style>
    .table-wrap { overflow-x:auto; border:1px solid var(--border); border-radius:var(--radius); background:var(--surface); box-shadow:var(--shadow); }
    .empty-state { padding:48px 20px; text-align:center; color:var(--text-muted); }
    .empty-state .material-symbols-outlined { font-size:42px; opacity:.5; display:block; margin-bottom:8px; }
</style>
@endpush

@section('content')
    <div class="page-heading">
        <span class="eyebrow">Operations</span>
        <h1 class="page-title">Viewings</h1>
        <p class="page-description">Monitor scheduled property viewings and staff feedback across all branches.</p>
    </div>

    <div class="table-wrap">
        <div class="empty-state">
            <span class="material-symbols-outlined">event</span>
            <p>Viewings module is not yet built. This table will populate automatically once Staff begin scheduling viewings.</p>
        </div>
    </div>
@endsection