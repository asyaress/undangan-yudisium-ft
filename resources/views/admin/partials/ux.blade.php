{{-- Shared admin UX: EduDash + Apple Design (response, restraint, clarity) --}}
<style>
    :root {
        --admin-spring: cubic-bezier(0.32, 0.72, 0, 1);
        --admin-press: 100ms ease-out;
    }

    .admin-ux .btn,
    .admin-ux .btn-primary-600,
    .admin-ux .btn-outline-primary-600,
    .admin-ux a.bg-hover-neutral-50,
    .admin-ux .dropdown-item {
        touch-action: manipulation;
        transition: transform var(--admin-press), background-color 180ms var(--admin-spring), border-color 180ms var(--admin-spring), color 180ms var(--admin-spring);
    }

    .admin-ux .btn:active,
    .admin-ux .btn-primary-600:active,
    .admin-ux .btn-outline-primary-600:active {
        transform: scale(0.97);
    }

    .admin-ux .btn:focus-visible,
    .admin-ux a:focus-visible,
    .admin-ux .form-select:focus-visible,
    .admin-ux .form-control:focus-visible {
        outline: 2px solid var(--primary-600, #25A194);
        outline-offset: 3px;
    }

    .admin-context-bar {
        position: sticky;
        top: 0;
        z-index: 20;
        margin-bottom: 24px;
        padding: 14px 16px;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.72);
        backdrop-filter: blur(16px) saturate(160%);
        -webkit-backdrop-filter: blur(16px) saturate(160%);
    }

    .admin-context-bar label {
        display: block;
        margin-bottom: 6px;
        font-size: 12px;
        font-weight: 700;
        color: #6b7280;
    }

    .admin-tabs {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 16px;
        padding: 6px;
        border-radius: 12px;
        background: #f3f4f6;
    }

    .admin-tabs a,
    .admin-tabs button {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-height: 40px;
        padding: 8px 14px;
        border: 0;
        border-radius: 10px;
        background: transparent;
        color: #4b5563;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
    }

    .admin-tabs a.is-active,
    .admin-tabs button.is-active {
        background: #fff;
        color: #0f766e;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
    }

    .admin-empty {
        padding: 48px 24px;
        text-align: center;
    }

    .admin-empty__icon {
        width: 56px;
        height: 56px;
        margin: 0 auto 14px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        background: rgba(37, 161, 148, 0.1);
        color: #25A194;
        font-size: 24px;
    }

    .admin-empty h6 {
        margin-bottom: 8px;
    }

    .admin-empty p {
        max-width: 42ch;
        margin: 0 auto 18px;
        color: #6b7280;
        font-size: 14px;
    }

    .admin-table-card .dataTables_wrapper .row:first-child,
    .admin-table-card .dataTables_wrapper .row:last-child {
        align-items: center;
        margin: 0;
        padding: 12px 16px;
    }

    .admin-table-card table.dataTable {
        border-collapse: collapse !important;
        margin: 0 !important;
    }

    .admin-table-card thead th {
        border-bottom: 1px solid #e5e7eb !important;
        color: #6b7280;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .admin-table-card tbody td {
        vertical-align: middle;
        padding-top: 14px !important;
        padding-bottom: 14px !important;
    }

    .admin-title {
        color: #111827;
        font-weight: 700;
        line-height: 1.35;
    }

    .admin-muted {
        color: #6b7280;
        font-size: 12px;
        line-height: 1.5;
    }

    .admin-link-clip {
        display: block;
        max-width: 320px;
        overflow: hidden;
        color: #6b7280;
        font-size: 12px;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .admin-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        line-height: 1;
    }

    .admin-chip--ok { background: rgba(37,161,148,0.12); color: #0f766e; }
    .admin-chip--warn { background: rgba(245,158,11,0.14); color: #b45309; }
    .admin-chip--info { background: rgba(72,127,255,0.12); color: #2563eb; }
    .admin-chip--mute { background: #f3f4f6; color: #4b5563; }

    .admin-metric {
        min-width: 72px;
        padding: 8px 10px;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        background: #fff;
    }

    .admin-metric span {
        display: block;
        color: #6b7280;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .admin-metric strong {
        display: block;
        margin-top: 2px;
        color: #111827;
        font-size: 18px;
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }

    .admin-action-menu .dropdown-toggle {
        width: 36px;
        height: 36px;
        border: 0;
        border-radius: 10px;
        background: transparent;
        color: #4b5563;
    }

    .admin-action-menu .dropdown-toggle:hover {
        background: #f3f4f6;
        color: #111827;
    }

    .admin-panel-soft {
        border: 1px dashed rgba(37, 161, 148, 0.28);
        border-radius: 12px;
        background: rgba(37, 161, 148, 0.04);
        padding: 16px;
    }

    @media (prefers-reduced-motion: reduce) {
        .admin-ux .btn,
        .admin-ux .btn-primary-600 {
            transition: background-color 200ms ease;
            transform: none !important;
        }
    }

    @media (prefers-reduced-transparency: reduce) {
        .admin-context-bar {
            background: #fff;
            backdrop-filter: none;
            -webkit-backdrop-filter: none;
        }
    }
</style>
