@extends('branch-manager.layouts.master')

@section('title', 'Payments & Finance')

@section('content')
<div class="page-heading">
    <div class="eyebrow">Operations Oversight</div>
    <h1 class="page-title">Payments & Finance</h1>
    <p class="page-description">Monitor rental collections, deposits, and branch financials.</p>
</div>

<div class="card">
    <div class="card-heading">
        <h2 class="card-title">Payment History</h2>
    </div>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="border-bottom: 1px solid #dfe6ef;">
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Lease #</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Amount</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Type</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Date</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Status</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="5" style="padding: 2rem; text-align: center; color: #a0aec0;">
                        Payments module is not yet built. Rental collections will appear here once recorded by Staff.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection