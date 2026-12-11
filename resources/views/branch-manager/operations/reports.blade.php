@extends('branch-manager.layouts.master')

@section('title', 'Branch Reports')

@section('content')
<div class="page-heading">
    <div class="eyebrow">Operations Oversight</div>
    <h1 class="page-title">Reports</h1>
    <p class="page-description">Generate regional financial, occupancy, and performance reports.</p>
</div>

<div class="card">
    <div class="card-heading">
        <h2 class="card-title">Available Reports</h2>
    </div>
    <div style="padding: 2rem; text-align: center; color: #a0aec0;">
        Reporting module is not yet built. Once all operations data is populated, you will be able to export:
        <ul style="list-style: none; padding: 0; margin-top: 1rem; text-align: left; display: inline-block;">
            <li>📊 Monthly Occupancy Report</li>
            <li>💰 Monthly Financial Report</li>
            <li>👥 Staff Performance Report</li>
            <li>📋 Application Turnaround Report</li>
        </ul>
    </div>
</div>
@endsection