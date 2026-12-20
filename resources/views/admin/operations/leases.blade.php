@extends('admin.layouts.master')

@section('title', 'Leases')

@push('styles')
<style>
    .table-wrap { overflow-x:auto; border:1px solid var(--border); border-radius:var(--radius); background:var(--surface); box-shadow:var(--shadow); }
    table.data-table { width:100%; border-collapse:collapse; font-size:13px; }
    table.data-table th { padding:12px 16px; background:var(--surface-soft); color:var(--text-muted); font-size:10px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; text-align:left; white-space:nowrap; border-bottom:1px solid var(--border); }
    table.data-table td { padding:14px 16px; border-bottom:1px solid var(--border); color:var(--text-body); vertical-align:middle; }
    table.data-table tr:last-child td { border-bottom:0; }
    table.data-table tr:hover td { background:var(--surface-soft); }
    .prop-title { color:var(--text-primary); font-weight:700; }
    .prop-sub   { color:var(--text-muted); font-size:11px; margin-top:2px; }
    .empty-state { padding:48px 20px; text-align:center; color:var(--text-muted); }
    .empty-state .material-symbols-outlined { font-size:42px; opacity:.5; display:block; margin-bottom:8px; }
</style>
@endpush

@section('content')
    <div class="page-heading">
        <span class="eyebrow">Operations</span>
        <h1 class="page-title">Leases</h1>
        <p class="page-description">Monitor active rental agreements and lease expirations.</p>
    </div>

    <div class="table-wrap">
        <div class="empty-state">
            <span class="material-symbols-outlined">description</span>
            <p>Leases module is not yet built. This table will populate once Staff create lease agreements.</p>
        </div>
    </div>
@endsection