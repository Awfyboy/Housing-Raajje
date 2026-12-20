@extends('admin.layouts.master')

@section('title', 'Reports')

@push('styles')
<style>
    .table-wrap { overflow-x:auto; border:1px solid var(--border); border-radius:var(--radius); background:var(--surface); box-shadow:var(--shadow); }
    .empty-state { padding:48px 20px; text-align:center; color:var(--text-muted); }
    .empty-state .material-symbols-outlined { font-size:42px; opacity:.5; display:block; margin-bottom:8px; }
    .empty-state ul { list-style:none; padding:0; margin:1rem 0 0; display:inline-block; text-align:left; }
    .empty-state li { margin-bottom:6px; }
</style>
@endpush

@section('content')
    <div class="page-heading">
        <span class="eyebrow">Operations</span>
        <h1 class="page-title">Reports</h1>
        <p class="page-description">Generate system-wide financial, occupancy, and branch performance reports.</p>
    </div>

    <div class="table-wrap">
        <div class="empty-state">
            <span class="material-symbols-outlined">bar_chart</span>
            <p>Reporting module is not yet built. Once all operations data is populated, you will be able to export:</p>
            <ul>
                <li>📊 Monthly Occupancy Report</li>
                <li>💰 Monthly Financial Report</li>
                <li>🏢 Branch Performance Comparison</li>
                <li>📋 Application Turnaround Report</li>
            </ul>
        </div>
    </div>
@endsection