@extends('branch-manager.layouts.master')

@section('title', 'Support & Escalations')

@section('content')
<div class="page-heading">
    <div class="eyebrow">Support</div>
    <h1 class="page-title">Support & Escalations</h1>
    <p class="page-description">Manage escalated disputes and support tickets for your branch.</p>
</div>

<div class="card">
    <div class="card-heading">
        <h2 class="card-title">Escalation Queue</h2>
    </div>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="border-bottom: 1px solid #dfe6ef;">
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Ticket</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Raised By</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Priority</th>
                    <th style="padding: 0.5rem 0.75rem; text-align: left; font-size: 11px; text-transform: uppercase; color: #71829e; font-weight: 700;">Status</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="4" style="padding: 2rem; text-align: center; color: #a0aec0;">
                        Support module is not yet built. Escalated disputes will appear here.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection