@extends('admin.layouts.master')

@section('title', 'Maintenance')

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
        <h1 class="page-title">Maintenance</h1>
        <p class="page-description">Monitor property repair requests and resolution times across all branches.</p>
    </div>

    <div class="table-wrap">
        <div class="empty-state">
            <span class="material-symbols-outlined">build</span>
            <p>Maintenance module is not yet built. Requests will appear here once submitted by Clients or Owners.</p>
        </div>
    </div>
@endsection