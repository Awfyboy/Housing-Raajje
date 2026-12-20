@extends('admin.layouts.master')

@section('title', 'Payments')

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
        <h1 class="page-title">Payments</h1>
        <p class="page-description">Monitor rental collections, deposits, and system-wide financials.</p>
    </div>

    <div class="table-wrap">
        <div class="empty-state">
            <span class="material-symbols-outlined">payments</span>
            <p>Payments module is not yet built. Rental collections will appear here once recorded by Staff.</p>
        </div>
    </div>
@endsection