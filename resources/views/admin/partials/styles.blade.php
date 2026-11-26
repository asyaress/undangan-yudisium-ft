<style>
    .admin-page {
        display: grid;
        gap: 16px;
    }

    .admin-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }

    .admin-stat {
        padding: 16px 18px;
        border-radius: 12px;
        border: 1px solid var(--line, #e5e7eb);
        background: #fff;
    }

    .admin-stat__label {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--muted, #6b7280);
    }

    .admin-stat__value {
        margin-top: 8px;
        font-size: 28px;
        line-height: 1;
        letter-spacing: -0.04em;
        font-weight: 700;
        color: #111827;
    }

    .admin-nav-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }

    .admin-nav-card {
        display: grid;
        gap: 6px;
        padding: 18px;
        min-height: 44px;
        border-radius: 12px;
        border: 1px solid var(--line, #e5e7eb);
        background: #fff;
        color: inherit;
        transition: border-color 0.18s ease, transform 100ms ease-out;
    }

    .admin-nav-card:hover,
    .admin-nav-card:focus {
        text-decoration: none;
        color: inherit;
        border-color: rgba(37, 161, 148, 0.4);
    }

    .admin-nav-card:active {
        transform: scale(0.97);
    }

    .admin-nav-card strong {
        font-size: 15px;
        letter-spacing: -0.03em;
    }

    .admin-nav-card span {
        color: var(--muted, #6b7280);
        font-size: 12px;
    }

    .admin-panel {
        border: 1px solid var(--line, #e5e7eb);
        border-radius: 12px;
        background: #fff;
        overflow: hidden;
    }

    .admin-panel__head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        padding: 18px 20px;
        border-bottom: 1px solid var(--line, #e5e7eb);
    }

    .admin-panel__head h2 {
        margin: 0;
        font-size: 17px;
        letter-spacing: -0.03em;
    }

    .admin-panel__body {
        padding: 20px;
    }

    .admin-toolbar {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        align-items: end;
        margin-bottom: 16px;
    }

    .admin-toolbar .field {
        min-width: 180px;
        flex: 1;
    }

    .admin-list {
        display: grid;
        gap: 12px;
    }

    .admin-row {
        border: 1px solid var(--line, #e5e7eb);
        border-radius: 12px;
        padding: 16px;
        background: #fff;
    }

    .admin-row__top {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        align-items: center;
        margin-bottom: 12px;
    }

    .admin-row__title {
        margin: 0;
        font-size: 16px;
        letter-spacing: -0.03em;
    }

    .admin-row__meta {
        margin: 4px 0 0;
        color: var(--muted, #6b7280);
        font-size: 12px;
    }

    .admin-link-box {
        display: flex;
        gap: 8px;
        align-items: stretch;
        margin-top: 12px;
    }

    .admin-link-box input {
        flex: 1;
        min-height: 40px;
        padding: 0 12px;
        border: 1px solid rgba(15, 23, 42, 0.1);
        border-radius: 10px;
        font-size: 12px;
        background: #f8fafc;
    }

    .btn.sm {
        min-height: 40px;
        padding: 0 14px;
        font-size: 13px;
    }

    .admin-table-wrap {
        overflow-x: auto;
    }

    .admin-table {
        width: 100%;
        border-collapse: collapse;
    }

    .admin-table th,
    .admin-table td {
        padding: 12px 14px;
        border-bottom: 1px solid var(--line, #e5e7eb);
        text-align: left;
        vertical-align: top;
    }

    .admin-table th {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--muted, #6b7280);
    }

    .admin-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .admin-empty {
        padding: 24px;
        text-align: center;
        color: var(--muted, #6b7280);
        font-size: 13px;
    }

    @media (max-width: 1100px) {
        .admin-stats,
        .admin-nav-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 640px) {
        .admin-stats,
        .admin-nav-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .admin-nav-card {
            transition: border-color 200ms ease;
            transform: none !important;
        }
    }
</style>
