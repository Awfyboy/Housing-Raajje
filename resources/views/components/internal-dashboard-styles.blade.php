<style>
    .internal-dashboard {
        display: grid;
        gap: 26px;
    }

    .dashboard-group {
        min-width: 0;
    }

    .dashboard-group-heading {
        margin-bottom: 14px;
    }

    .dashboard-group-title {
        margin: 0;
        color: var(--text-primary);
        font-size: 17px;
        font-weight: 800;
    }

    .dashboard-group-description {
        margin: 4px 0 0;
        color: var(--text-muted);
        font-size: 12px;
    }

    .internal-dashboard .stats-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
        margin-bottom: 0;
    }

    .internal-dashboard .stats-grid-two {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .internal-dashboard .metric-card {
        display: flex;
        min-width: 0;
        min-height: 205px;
        flex-direction: column;
        transition: transform .2s, box-shadow .2s;
    }

    .internal-dashboard .metric-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 30px rgba(20, 35, 60, .08);
    }

    .internal-dashboard .metric-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .internal-dashboard .metric-label {
        color: var(--text-muted);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .1em;
        text-transform: uppercase;
    }

    .internal-dashboard .metric-icon {
        display: inline-grid;
        place-items: center;
        width: 38px;
        height: 38px;
        flex-shrink: 0;
        border-radius: 10px;
        background: var(--surface-soft);
        color: var(--primary-hover);
    }

    .internal-dashboard .metric-value {
        margin-top: 16px;
        color: var(--text-primary);
        font-family: 'Manrope', sans-serif;
        font-size: 36px;
        font-weight: 800;
        line-height: 1.15;
        letter-spacing: -.04em;
    }

    .internal-dashboard .metric-trend {
        margin-top: 10px;
    }

    .internal-dashboard .metric-footer {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-top: auto;
        padding-top: 15px;
        border-top: 1px solid var(--border);
        color: var(--text-muted);
        font-size: 11px;
    }

    .internal-dashboard .metric-footer strong {
        color: var(--text-primary);
        text-align: right;
    }

    .internal-dashboard .metric-footer-split > div {
        display: grid;
        gap: 4px;
    }

    .internal-dashboard .metric-footer-split span {
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .05em;
        text-transform: uppercase;
    }

    @media (max-width: 1000px) {
        .internal-dashboard .stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 600px) {
        .internal-dashboard .stats-grid {
            grid-template-columns: 1fr;
            gap: 14px;
        }

        .internal-dashboard .metric-card {
            min-height: 185px;
        }
    }
</style>
