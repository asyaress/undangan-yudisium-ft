{{-- Komponen tata letak admin: pemilih event, checklist, langkah input, tab kategori. --}}
<style>
    /* ---------- Brand sidebar ---------- */
    .sidebar-brand { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .sidebar-brand__logo { width: 38px; height: 38px; object-fit: contain; flex-shrink: 0; }
    .sidebar-brand__text { display: flex; flex-direction: column; line-height: 1.15; min-width: 0; }
    .sidebar-brand__text strong { font-size: 16px; color: var(--text-primary-light); letter-spacing: -0.01em; }
    .sidebar-brand__text small { font-size: 12px; color: var(--text-secondary-light); }
    .sidebar.active:not(:hover) .sidebar-brand__text { display: none; }
    .sidebar-menu .sidebar-menu-group-title { margin-top: 14px; font-size: 11px; letter-spacing: .08em; text-transform: uppercase; }
    .sidebar-menu li > a { position: relative; }
    .sidebar-count {
        margin-inline-start: auto; min-width: 26px; padding: 1px 8px; border-radius: 999px;
        background: var(--neutral-100); color: var(--text-secondary-light);
        font-size: 11px; font-weight: 700; text-align: center;
    }
    .sidebar-menu li > a.active-page .sidebar-count { background: rgba(255,255,255,.22); color: inherit; }
    .sidebar.active:not(:hover) .sidebar-count { display: none; }
    .sidebar-menu li.dropdown > a .sidebar-count { margin-inline-end: 18px; }

    /* ---------- Pemilih event (navbar) ---------- */
    .event-switcher__button {
        display: flex; align-items: center; gap: 10px; max-width: 520px; width: 100%;
        padding: 6px 12px 6px 6px; border: 1px solid var(--border-color); border-radius: 12px;
        background: var(--white); text-align: start;
    }
    .event-switcher__button:hover { border-color: var(--primary-200); }
    .event-switcher__icon {
        width: 36px; height: 36px; flex-shrink: 0; border-radius: 10px;
        display: inline-flex; align-items: center; justify-content: center;
        background: var(--primary-50); color: var(--primary-600); font-size: 18px;
    }
    .event-switcher__text { display: flex; flex-direction: column; min-width: 0; flex: 1; }
    .event-switcher__label { font-size: 11px; font-weight: 600; color: var(--text-secondary-light); text-transform: uppercase; letter-spacing: .06em; }
    .event-switcher__name { font-size: 14px; font-weight: 700; color: var(--text-primary-light); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .event-switcher__caret { color: var(--text-secondary-light); font-size: 18px; }
    .event-switcher__menu { width: min(420px, 92vw); border-radius: 12px; }
    .event-switcher__hint { margin: 4px 8px 8px; font-size: 12px; color: var(--text-secondary-light); }
    .event-switcher__item {
        display: flex; align-items: center; gap: 8px; width: 100%; padding: 10px 10px;
        border: 0; border-radius: 8px; background: transparent; color: var(--text-primary-light);
        text-align: start; font-size: 14px; text-decoration: none;
    }
    .event-switcher__item:hover { background: var(--neutral-100); color: var(--text-primary-light); }
    .event-switcher__item.is-current { background: var(--primary-50); font-weight: 600; }
    .event-switcher__item-name { flex: 1; min-width: 0; }
    .admin-avatar {
        width: 40px; height: 40px; border-radius: 50%; flex-shrink: 0;
        display: inline-flex; align-items: center; justify-content: center;
        background: var(--primary-600); color: #fff; font-weight: 700;
    }

    /* ---------- Kartu umum ---------- */
    .ws-card { background: var(--white); border: 1px solid var(--border-color); border-radius: 14px; }
    .ws-card__body { padding: 20px; }
    .ws-card__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 18px 20px; border-bottom: 1px solid var(--border-color); }
    .ws-card__title { margin: 0; font-size: 16px !important; font-weight: 700; color: var(--text-primary-light); }
    .ws-card__sub { margin: 4px 0 0; font-size: 13px; color: var(--text-secondary-light); }
    .ws-stat { padding: 16px 18px; }
    .ws-stat__label { font-size: 12px; font-weight: 600; color: var(--text-secondary-light); margin-bottom: 6px; display: flex; align-items: center; gap: 6px; }
    .ws-stat__value { font-size: 28px; font-weight: 700; line-height: 1.1; color: var(--text-primary-light); letter-spacing: -0.02em; }
    .ws-stat__note { margin-top: 6px; font-size: 12px; color: var(--text-secondary-light); }
    .ws-progress { height: 6px; border-radius: 999px; background: var(--neutral-100); overflow: hidden; margin-top: 10px; }
    .ws-progress > span { display: block; height: 100%; border-radius: inherit; background: var(--primary-600); }

    /* ---------- Banner event ---------- */
    .ws-hero {
        display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;
        padding: 22px 24px; border-radius: 16px; color: #fff;
        background: linear-gradient(120deg, #1C7F73 0%, #25A194 60%, #3cb8aa 100%);
    }
    .ws-hero__eyebrow { font-size: 12px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; opacity: .85; }
    .ws-hero__title { margin: 4px 0 6px; font-size: 24px !important; line-height: 1.25; font-weight: 700; color: #fff; }
    .ws-hero__meta { display: flex; flex-wrap: wrap; gap: 6px 16px; font-size: 14px; opacity: .92; }
    .ws-hero__meta span { display: inline-flex; align-items: center; gap: 6px; }
    .ws-hero .btn-light { background: #fff; color: #1C7F73; border: 0; font-weight: 600; }
    .ws-hero .btn-ghost { background: rgba(255,255,255,.14); color: #fff; border: 1px solid rgba(255,255,255,.35); font-weight: 600; }
    .ws-hero .btn-ghost:hover { background: rgba(255,255,255,.24); color: #fff; }

    /* ---------- Checklist persiapan ---------- */
    .ws-checklist { list-style: none; margin: 0; padding: 0; }
    .ws-check { display: flex; align-items: center; gap: 14px; padding: 14px 20px; border-top: 1px solid var(--border-color); }
    .ws-check:first-child { border-top: 0; }
    .ws-check__mark {
        width: 30px; height: 30px; flex-shrink: 0; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
        border: 2px solid var(--neutral-200); color: var(--text-secondary-light); font-size: 13px; font-weight: 700;
    }
    .ws-check.is-done .ws-check__mark { border-color: var(--primary-600); background: var(--primary-600); color: #fff; font-size: 16px; }
    .ws-check__body { flex: 1; min-width: 0; }
    .ws-check__title { font-weight: 600; color: var(--text-primary-light); }
    .ws-check__text { font-size: 13px; color: var(--text-secondary-light); }
    .ws-check.is-done .ws-check__title { color: var(--text-secondary-light); }

    /* ---------- Langkah input (import) ---------- */
    .ws-steps { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
    .ws-step { position: relative; padding: 18px; border: 1px solid var(--border-color); border-radius: 12px; background: var(--white); }
    .ws-step__num {
        width: 28px; height: 28px; border-radius: 50%; margin-bottom: 10px;
        display: inline-flex; align-items: center; justify-content: center;
        background: var(--primary-50); color: var(--primary-700); font-weight: 700; font-size: 13px;
    }
    .ws-step__title { font-weight: 700; color: var(--text-primary-light); margin-bottom: 4px; }
    .ws-step__text { font-size: 13px; color: var(--text-secondary-light); margin-bottom: 12px; }
    @media (max-width: 991px) { .ws-steps { grid-template-columns: 1fr; } }

    /* ---------- Info event yang sedang dikelola ---------- */
    .ws-context {
        display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
        margin-bottom: 20px; padding: 10px 14px; border-radius: 10px;
        background: var(--primary-50); color: var(--primary-700); font-size: 13px;
    }
    .ws-context strong { color: var(--text-primary-light); }
    .ws-context.is-archive { background: var(--warning-50); color: #92400e; }

    /* ---------- Tab kategori tamu ---------- */
    .ws-cat-tabs { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 4px; margin-bottom: 20px; scrollbar-width: thin; }
    .ws-cat-tab {
        display: inline-flex; align-items: center; gap: 8px; flex-shrink: 0;
        padding: 9px 14px; border-radius: 999px; border: 1px solid var(--border-color);
        background: var(--white); color: var(--text-primary-light); font-size: 13px; font-weight: 600; text-decoration: none;
    }
    .ws-cat-tab:hover { border-color: var(--primary-200); color: var(--primary-700); }
    .ws-cat-tab.is-active { background: var(--primary-600); border-color: var(--primary-600); color: #fff; }
    .ws-cat-tab__count { padding: 0 7px; border-radius: 999px; background: var(--neutral-100); color: var(--text-secondary-light); font-size: 11px; }
    .ws-cat-tab.is-active .ws-cat-tab__count { background: rgba(255,255,255,.25); color: #fff; }

    /* ---------- Segmen tab halaman ---------- */
    .admin-tabs a .ws-badge { padding: 0 7px; border-radius: 999px; background: var(--white); font-size: 11px; color: var(--text-secondary-light); }

    /* ---------- Quick links ---------- */
    .ws-quick { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border: 1px solid var(--border-color); border-radius: 12px; color: var(--text-primary-light); text-decoration: none; }
    .ws-quick:hover { border-color: var(--primary-200); color: var(--text-primary-light); background: var(--primary-50); }
    .ws-quick__icon { width: 38px; height: 38px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; background: var(--neutral-100); color: var(--primary-700); font-size: 18px; flex-shrink: 0; }
    .ws-quick__title { font-weight: 600; font-size: 14px; }
    .ws-quick__text { font-size: 12px; color: var(--text-secondary-light); }

    [data-theme=dark] .event-switcher__item.is-current,
    [data-theme=dark] .ws-context { background: rgba(37,161,148,.15); }
    [data-theme=dark] .ws-context strong { color: #fff; }
</style>
<style>
    /* Tabel yang teksnya boleh turun baris (nama panjang, jabatan, catatan). */
    .ws-wrap-table th, .ws-wrap-table td { white-space: normal; }
    .ws-wrap-table td.text-nowrap { white-space: nowrap; }
    .ws-wrap-table { width: 100% !important; min-width: 0 !important; }
    .ws-wrap-table td:nth-child(2) { min-width: 220px; }
    .admin-action-menu .dropdown-toggle::after { display: none; }
    td.text-nowrap > * { vertical-align: middle; }
</style>
<style>
    /* Navbar tetap muat di layar HP: nama event dipotong dengan elipsis. */
    .navbar-header .min-w-0, .event-switcher { min-width: 0; }
    .event-switcher { flex: 1 1 auto; max-width: 520px; }
    @media (max-width: 575px) {
        .event-switcher__label { display: none; }
        .event-switcher__icon { width: 30px; height: 30px; font-size: 16px; }
        .event-switcher__name { font-size: 13px; }
    }
</style>
<style>
    /* ---------- Form bersama: bagian bernomor, label jelas, autosave di atas ---------- */
    .form-savebar {
        position: sticky; top: 76px; z-index: 15;
        display: flex; align-items: center; gap: 8px; margin-bottom: 14px;
        padding: 10px 14px; border-radius: 10px; border: 1px solid var(--border-color);
        background: var(--white); color: var(--text-secondary-light); font-size: 13px; font-weight: 600;
        box-shadow: 0 6px 18px rgba(15, 23, 42, .06);
    }
    .form-savebar i { color: var(--primary-600); }
    .form-jump { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 18px; }
    .form-jump a {
        padding: 6px 12px; border-radius: 999px; border: 1px solid var(--border-color);
        background: var(--white); color: var(--text-secondary-light); font-size: 12px; font-weight: 600; text-decoration: none;
    }
    .form-jump a:hover { border-color: var(--primary-200); color: var(--primary-700); }
    .form-stack { display: grid; gap: 16px; }
    .form-section { padding: 20px; border: 1px solid var(--border-color); border-radius: 14px; background: var(--white); scroll-margin-top: 140px; }
    .form-section__head { display: flex; gap: 12px; align-items: flex-start; margin-bottom: 16px; }
    .form-section__num {
        width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0;
        display: inline-flex; align-items: center; justify-content: center;
        background: var(--primary-50); color: var(--primary-700); font-weight: 700; font-size: 13px;
    }
    .form-section__title { margin: 2px 0 2px; font-size: 16px !important; font-weight: 700; color: var(--text-primary-light); }
    .form-section__desc { margin: 0; font-size: 13px; color: var(--text-secondary-light); }
    .form-stack .form-label {
        margin-bottom: 6px; font-size: 13px; font-weight: 600; letter-spacing: 0; text-transform: none; color: var(--text-primary-light);
    }
    .form-stack .form-group { margin-bottom: 14px; }
    .form-hint { margin-top: 6px; font-size: 12px; color: var(--text-secondary-light); }
    .form-switch-row { display: flex; gap: 12px; align-items: flex-start; padding: 12px 14px; border: 1px solid var(--border-color); border-radius: 10px; }
    .form-switch-row .form-check-input { width: 2.4em; height: 1.3em; margin-top: 2px; flex-shrink: 0; border-radius: 2em; cursor: pointer; }
    .form-stack .form-switch-row label { margin: 0; cursor: pointer; text-transform: none; letter-spacing: 0; font-size: 13px; font-weight: 400; color: var(--text-secondary-light); }
    .form-switch-row label strong { display: block; font-size: 14px; color: var(--text-primary-light); }
    .form-more { margin-top: 14px; padding: 12px 14px; border-radius: 10px; background: var(--neutral-100); }
    .form-more summary { cursor: pointer; font-weight: 600; font-size: 13px; color: var(--primary-700); }
    .form-choice-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px; }
    .form-choice { position: relative; display: block; margin: 0; padding: 12px 14px 12px 40px; border: 1px solid var(--border-color); border-radius: 10px; cursor: pointer; }
    .form-choice input { position: absolute; left: 14px; top: 15px; }
    .form-choice strong { display: block; font-size: 14px; color: var(--text-primary-light); }
    .form-choice span { display: block; font-size: 12px; color: var(--text-secondary-light); text-transform: none; letter-spacing: 0; font-weight: 400; }
    .form-choice:has(input:checked) { border-color: var(--primary-600); background: var(--primary-50); }
    [data-theme=dark] .form-choice:has(input:checked) { background: rgba(37,161,148,.14); }
</style>
<style>
    .preview-toolbar h2 { font-size: 15px !important; line-height: 1.3; }
    .dashboard-main-body .card > .header h2 { font-size: 16px !important; }
</style>
<style>
    /* Kolom preview menempel saat form discroll. */
    .event-editor-grid, .category-editor-grid, .recipient-editor-grid { align-items: stretch !important; }
    .preview-shell { position: sticky; top: 132px !important; }
    @media (max-width: 1199px) { .preview-shell { position: static; } }
</style>
<style>
    .form-stack label.form-choice { text-transform: none; letter-spacing: 0; font-size: 13px; font-weight: 400; color: var(--text-secondary-light); }
</style>
<style>
    .theme-customization__button { display: none !important; }
</style>
