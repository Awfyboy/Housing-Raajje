@push('styles')
    <style>
        .support-page { max-width: 1180px; margin: 0 auto; }
        .support-page-customer { padding-top: 2rem; }
        .support-header, .support-panel, .support-card { margin-bottom: 20px; }
        .support-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; }
        .support-title { margin: 0 0 6px; font-size: 28px; font-weight: 750; }
        .support-subtitle, .support-muted { color: #64748b; }
        .support-panel, .support-card { padding: 20px; border: 1px solid #dfe6ef; border-radius: 12px; background: #fff; }
        .support-table-wrap { overflow-x: auto; }
        .support-table { width: 100%; border-collapse: collapse; }
        .support-table th, .support-table td { padding: 12px 10px; border-bottom: 1px solid #e8edf3; text-align: left; vertical-align: top; }
        .support-table th { color: #64748b; font-size: 12px; text-transform: uppercase; }
        .support-table tr:last-child td { border-bottom: 0; }
        .support-link { color: #165d9c; font-weight: 650; text-decoration: none; }
        .support-link:hover { text-decoration: underline; }
        .support-button { display: inline-block; padding: 9px 14px; border: 0; border-radius: 7px; background: #145d9c; color: #fff; font-weight: 650; text-decoration: none; cursor: pointer; }
        .support-button:hover { background: #0e4778; color: #fff; }
        .support-button-secondary { background: #e8eef5; color: #24364b; }
        .support-button-secondary:hover { background: #dce5ef; color: #24364b; }
        .support-button-danger { background: #a93333; }
        .support-badge { display: inline-block; padding: 4px 8px; border-radius: 999px; background: #edf2f7; color: #334155; font-size: 12px; font-weight: 650; text-transform: capitalize; }
        .support-badge.status-resolved, .support-badge.status-closed { background: #dcfce7; color: #166534; }
        .support-badge.status-escalated { background: #fef3c7; color: #92400e; }
        .support-badge.status-in_progress { background: #dbeafe; color: #1e40af; }
        .support-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .support-field { display: flex; flex-direction: column; gap: 6px; }
        .support-field-full { grid-column: 1 / -1; }
        .support-field label { font-weight: 650; }
        .support-input, .support-field select, .support-field textarea { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 7px; background: #fff; color: #172033; font: inherit; }
        .support-field textarea { min-height: 150px; resize: vertical; }
        .support-error { color: #b42318; font-size: 13px; }
        .support-flash { margin-bottom: 16px; padding: 12px 14px; border-radius: 8px; background: #ecfdf3; color: #166534; }
        .support-error-box { margin-bottom: 16px; padding: 12px 14px; border-radius: 8px; background: #fef2f2; color: #991b1b; }
        .support-description { white-space: pre-wrap; overflow-wrap: anywhere; }
        .support-message { padding: 14px 0; border-bottom: 1px solid #e8edf3; }
        .support-message:last-child { border-bottom: 0; }
        .support-message-heading { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 6px; }
        .support-meta-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .support-meta-label { display: block; color: #64748b; font-size: 12px; }
        .support-actions { display: flex; flex-wrap: wrap; gap: 10px; align-items: end; }
        .support-timeline { margin: 0; padding-left: 20px; }
        .support-timeline li { padding: 0 0 12px 4px; }
        @media (max-width: 640px) {
            .support-header { flex-direction: column; }
            .support-form-grid, .support-meta-grid { grid-template-columns: 1fr; }
            .support-field-full { grid-column: auto; }
            .support-panel, .support-card { padding: 15px; }
        }
    </style>
@endpush
