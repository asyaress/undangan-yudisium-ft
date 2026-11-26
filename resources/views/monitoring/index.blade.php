@extends('layouts.dashboard')

@section('title', $title)
@section('breadcrumb_parent', 'Operasional')
@section('breadcrumb_active', $title)

@php
    $isStudent = $type === 'mahasiswa';
    $statusOptions = $isStudent
        ? ['all' => 'Semua', 'attending' => 'Hadir', 'declined' => 'Berhalangan', 'pending' => 'Belum Konfirmasi', 'checked_in' => 'Sudah check-in']
        : ['all' => 'Semua', 'attending' => 'Bersedia Hadir', 'declined' => 'Berhalangan', 'represented' => 'Diwakilkan', 'pending' => 'Belum Konfirmasi'];
    $query = request()->query();
@endphp

@section('page_actions')
    <a href="{{ route('monitoring.export', array_merge(['type' => $type], $query, ['format' => 'xls'])) }}" class="btn btn-success-600 btn-sm d-flex align-items-center gap-2"><i class="ri-file-excel-2-line"></i> Export Excel</a>
    <a href="{{ route('monitoring.export', array_merge(['type' => $type], $query, ['format' => 'pdf'])) }}" class="btn btn-danger-600 btn-sm d-flex align-items-center gap-2" target="_blank"><i class="ri-file-pdf-2-line"></i> Export PDF</a>
    @if ($isStudent)
        <a href="{{ route('admin.checkin.manual.index') }}" class="btn btn-primary-600 btn-sm d-flex align-items-center gap-2"><i class="ri-checkbox-circle-line"></i> Check-in Manual</a>
    @endif
@endsection

@push('head')
    <link rel="stylesheet" href="{{ asset('assets-template/assets/vendor/toastr/toastr.min.css') }}">
    <style>
        #toast-container.toast-top-right {
            right: 18px;
            top: 78px;
        }

        #toast-container > div {
            width: min(390px, calc(100vw - 36px));
            border-radius: 14px;
            padding: 16px 42px 16px 18px;
            background-image: none !important;
            box-shadow: 0 16px 38px rgba(15, 23, 42, 0.18);
            opacity: 1;
        }

        #toast-container > .toast-success,
        #toast-container > .toast-info,
        #toast-container > .toast-warning,
        #toast-container > .toast-error {
            background-image: none !important;
        }

        #toast-container .toast-close-button {
            position: absolute;
            top: 12px;
            right: 14px;
            float: none;
            opacity: 0.55;
            text-shadow: none;
        }

        #toast-container > div:hover {
            box-shadow: 0 18px 42px rgba(15, 23, 42, 0.22);
            opacity: 1;
        }

        #toast-container .toast-title {
            display: block;
            margin-bottom: 4px;
            font-size: 0.95rem;
            line-height: 1.35;
        }

        #toast-container .toast-message {
            color: rgba(255, 255, 255, 0.82);
            font-size: 0.88rem;
            line-height: 1.45;
        }

        #toast-container .toast-success {
            background-color: #047857;
        }

        #toast-container .toast-info {
            background-color: #2563eb;
        }

        #toast-container .toast-warning {
            background-color: #D9450B;
        }
    </style>
@endpush

@section('content')
@include('layouts.partials.block-header')

<style>
    .monitor-shell {
        display: grid;
        gap: 14px;
    }

    .monitor-tabs {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .monitor-tab {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-height: 44px;
        border: 1px solid #dfe3ea;
        border-radius: 12px;
        padding: 10px 14px;
        background: #fff;
        color: #4b5563;
        font-weight: 700;
        text-decoration: none;
        touch-action: manipulation;
    }

    .monitor-tab:active {
        transform: scale(0.97);
    }

    .monitor-tab.active {
        background: #F5530D;
        border-color: #F5530D;
        color: #fff;
        box-shadow: 0 8px 20px rgba(245, 83, 13, 0.16);
    }

    .monitor-stat-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 190px), 1fr));
        gap: 12px;
    }

    .monitor-stat {
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        background: #fff;
        padding: 16px;
        min-height: 112px;
        display: grid;
        align-content: space-between;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .monitor-stat span {
        color: #6b7280;
        font-size: 0.74rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .monitor-stat strong {
        display: block;
        color: #111827;
        font-size: 2rem;
        line-height: 1;
        margin-top: 8px;
    }

    .monitor-stat small {
        color: #6b7280;
        margin-top: 8px;
    }

    .monitor-panel {
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .monitor-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 14px 16px;
        border-bottom: 1px solid #eef0f4;
    }

    .monitor-panel-head h2 {
        margin: 0;
        font-size: 1rem;
        font-weight: 800;
        color: #111827;
    }

    .live-indicator {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #047857;
        font-size: 0.82rem;
        font-weight: 800;
    }

    .live-dot {
        width: 9px;
        height: 9px;
        border-radius: 999px;
        background: #10b981;
        box-shadow: 0 0 0 5px rgba(16, 185, 129, 0.12);
        animation: livePulse 1.5s ease-in-out infinite;
    }

    @keyframes livePulse {
        50% { transform: scale(0.78); opacity: 0.6; }
    }

    .monitor-filter {
        padding: 16px;
    }

    .monitor-filter .form-control {
        border-radius: 10px;
    }

    .status-pills {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-top: 8px;
    }

    .status-pill {
        border: 1px solid #dfe3ea;
        background: #fff;
        color: #4b5563;
        border-radius: 999px;
        padding: 7px 12px;
        font-size: 0.82rem;
        font-weight: 800;
        text-decoration: none;
    }

    .status-pill.active {
        border-color: rgba(245, 83, 13, 0.32);
        background: #fff3ee;
        color: #D9450B;
    }

    .monitor-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        padding: 12px 16px;
        border-bottom: 1px solid #eef0f4;
        background: #fafafa;
    }

    .sound-btn {
        width: 38px;
        height: 38px;
        border: 1px solid #dfe3ea;
        border-radius: 999px;
        background: #fff;
        color: #4b5563;
        padding: 0;
        font-weight: 800;
        cursor: pointer;
        display: inline-grid;
        place-items: center;
    }

    .sound-btn.is-on {
        border-color: rgba(4, 120, 87, 0.24);
        color: #047857;
        background: rgba(4, 120, 87, 0.07);
    }

    .monitor-list {
        display: grid;
        gap: 14px;
        padding: 14px;
        max-height: 68vh;
        overflow: auto;
    }

    .program-section {
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        background: #fff;
        overflow: hidden;
    }

    .program-section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 14px 16px;
        background: #fafafa;
        border-bottom: 1px solid #eef0f4;
    }

    .program-section-head h3 {
        margin: 0;
        color: #111827;
        font-size: 1rem;
        font-weight: 800;
    }

    .program-section-head span {
        color: #6b7280;
        font-size: 0.76rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .program-section-meta {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        color: #6b7280;
        font-size: 0.84rem;
        font-weight: 700;
    }

    .program-section-meta strong {
        color: #111827;
    }

    .program-section-body {
        display: grid;
        gap: 8px;
        padding: 10px;
    }

    .monitor-row {
        display: grid;
        grid-template-columns: minmax(0, 1.2fr) minmax(0, 0.9fr) minmax(0, 0.8fr) minmax(0, 0.8fr);
        gap: 10px;
        align-items: center;
        border: 1px solid #edf0f4;
        border-radius: 10px;
        background: #fff;
        padding: 12px;
    }

    .monitor-row.is-student {
        grid-template-columns: minmax(0, 1.1fr) minmax(0, 0.95fr) minmax(0, 0.82fr) minmax(0, 0.82fr) minmax(148px, 0.9fr);
    }

    .monitor-row.is-private {
        grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.9fr) minmax(0, 0.82fr) minmax(128px, 0.7fr);
    }

    .monitor-columns-head {
        display: grid;
        gap: 10px;
        padding: 0 12px 4px;
        color: #6b7280;
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.07em;
        text-transform: uppercase;
    }

    .monitor-columns-head.is-student {
        grid-template-columns: minmax(0, 1.1fr) minmax(0, 0.95fr) minmax(0, 0.82fr) minmax(0, 0.82fr) minmax(148px, 0.9fr);
    }

    .signature-download-link {
        display: inline-block;
        margin: 0;
        padding: 0;
        border: 0;
        background: none;
        color: #D9450B;
        font-size: 0.78rem;
        font-weight: 800;
        text-decoration: none;
        cursor: pointer;
    }

    .signature-download-link:hover,
    .signature-download-link:focus-visible {
        text-decoration: underline;
    }

    .monitor-row.is-new {
        animation: rowFlash 1.6s ease-out;
    }

    @keyframes rowFlash {
        0% { background: #fff3ee; border-color: rgba(245, 83, 13, 0.36); }
        100% { background: #fff; border-color: #edf0f4; }
    }

    .row-name strong {
        color: #111827;
        font-weight: 800;
    }

    .row-name small,
    .row-muted {
        color: #6b7280;
        font-size: 0.82rem;
    }

    .row-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
    }

    .row-name small + small {
        margin-top: 2px;
    }

    .badge-soft {
        display: inline-flex;
        align-items: center;
        width: fit-content;
        border-radius: 999px;
        padding: 6px 10px;
        font-size: 0.78rem;
        font-weight: 800;
        background: #f3f4f6;
        color: #4b5563;
    }

    .badge-soft.good {
        background: rgba(4, 120, 87, 0.09);
        color: #047857;
    }

    .badge-soft.bad {
        background: rgba(185, 28, 28, 0.09);
        color: #b91c1c;
    }

    .badge-soft.warn {
        background: #fff3ee;
        color: #D9450B;
    }

    .signature-preview {
        display: grid;
        gap: 6px;
        justify-items: start;
    }

    .signature-preview-label {
        color: #6b7280;
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.07em;
        text-transform: uppercase;
    }

    .signature-preview a {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 148px;
        height: 56px;
        border: 1px solid #dfe3ea;
        border-radius: 8px;
        background: #fff;
        overflow: hidden;
        text-decoration: none;
    }

    .signature-preview img {
        display: block;
        max-width: 136px;
        max-height: 46px;
        object-fit: contain;
    }

    .signature-empty {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 36px;
        padding: 0 10px;
        border: 1px dashed #d1d5db;
        border-radius: 8px;
        color: #6b7280;
        font-size: 0.8rem;
        font-weight: 700;
    }

    .monitor-empty {
        padding: 28px;
        text-align: center;
        color: #6b7280;
    }

    @media (max-width: 992px) {
        .monitor-row {
            grid-template-columns: 1fr 1fr;
        }

        .monitor-row.is-student,
        .monitor-row.is-private {
            grid-template-columns: 1fr 1fr;
        }

        .monitor-columns-head.is-student {
            display: none;
        }
    }

    @media (max-width: 640px) {
        .monitor-stat-grid,
        .monitor-row,
        .monitor-row.is-student,
        .monitor-row.is-private {
            grid-template-columns: 1fr;
        }

        .monitor-panel-head,
        .monitor-toolbar,
        .program-section-head {
            align-items: stretch;
            flex-direction: column;
        }

        .monitor-tab {
            flex: 1 1 100%;
            justify-content: center;
        }

        .program-section-meta {
            gap: 8px;
        }

        #toast-container.toast-top-right {
            top: 64px;
            right: 12px;
            left: 12px;
        }

        #toast-container > div {
            width: 100%;
        }
    }
</style>

<div class="monitor-shell" id="monitorApp"
     data-live-url="{{ route('monitoring.live', array_merge(['type' => $type], $query)) }}"
     data-type="{{ $type }}">
    <div class="card radius-12 bg-base">
        <div class="card-body p-16 pb-0">
            <ul class="nav nav-pills style-three px-0 border-bottom-0 monitor-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link px-24 monitor-tab {{ $isStudent ? 'active' : '' }}" href="{{ route('monitoring.mahasiswa', $query) }}"><i class="ri-graduation-cap-line"></i> Rekap Mahasiswa</a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link px-24 border-end-0 monitor-tab {{ ! $isStudent ? 'active' : '' }}" href="{{ route('monitoring.private', $query) }}"><i class="ri-mail-open-line"></i> Rekap Tamu</a>
                </li>
            </ul>
        </div>
    </div>

    <div class="row gy-4 monitor-stat-grid">
        <div class="col-sm-6 col-xl">
            <div class="card shadow-1 radius-8 gradient-bg-end-1 h-100 monitor-stat">
                <div class="card-body p-20">
                    <p class="fw-medium text-primary-light mb-8">Total Data</p>
                    <h6 class="mb-0" data-stat="total">{{ number_format($summary['total']) }}</h6>
                    <p class="text-sm text-secondary-light mt-8 mb-0">{{ $isStudent ? 'Mahasiswa yudisium' : 'Penerima private' }}</p>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl">
            <div class="card shadow-1 radius-8 gradient-bg-end-2 h-100 monitor-stat">
                <div class="card-body p-20">
                    <p class="fw-medium text-primary-light mb-8">Konfirmasi Hadir</p>
                    <h6 class="mb-0" data-stat="attending">{{ number_format($summary['attending']) }}</h6>
                    <p class="text-sm text-secondary-light mt-8 mb-0" data-rate="responded">{{ $summary['responded_rate'] }}% sudah merespons</p>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl">
            <div class="card shadow-1 radius-8 gradient-bg-end-3 h-100 monitor-stat">
                <div class="card-body p-20">
                    <p class="fw-medium text-primary-light mb-8">Berhalangan</p>
                    <h6 class="mb-0" data-stat="declined">{{ number_format($summary['declined']) }}</h6>
                    <p class="text-sm text-secondary-light mt-8 mb-0">Konfirmasi tidak hadir</p>
                </div>
            </div>
        </div>
        @unless ($isStudent)
            <div class="col-sm-6 col-xl">
                <div class="card shadow-1 radius-8 gradient-bg-end-4 h-100 monitor-stat">
                    <div class="card-body p-20">
                        <p class="fw-medium text-primary-light mb-8">Diwakilkan</p>
                        <h6 class="mb-0" data-stat="represented">{{ number_format($summary['represented']) }}</h6>
                        <p class="text-sm text-secondary-light mt-8 mb-0">Hadir melalui perwakilan</p>
                    </div>
                </div>
            </div>
        @endunless
        <div class="col-sm-6 col-xl">
            <div class="card shadow-1 radius-8 gradient-bg-end-5 h-100 monitor-stat">
                <div class="card-body p-20">
                    <p class="fw-medium text-primary-light mb-8">{{ $isStudent ? 'Sudah Check-in' : 'Belum Konfirmasi' }}</p>
                    <h6 class="mb-0" data-stat="{{ $isStudent ? 'checked_in' : 'pending' }}">{{ number_format($isStudent ? $summary['checked_in'] : $summary['pending']) }}</h6>
                    <p class="text-sm text-secondary-light mt-8 mb-0">{{ $isStudent ? $summary['checkin_rate'].'% sudah check-in' : 'Menunggu respons' }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-1 radius-12 bg-base monitor-panel">
        <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center justify-content-between monitor-panel-head">
            <h6 class="text-lg fw-semibold mb-0">Filter {{ $title }}</h6>
            <span class="live-indicator" title="Status live" aria-label="Status live"><span class="live-dot"></span></span>
        </div>
        <div class="card-body p-20">
        <form class="monitor-filter" method="get" action="{{ $isStudent ? route('monitoring.mahasiswa') : route('monitoring.private') }}">
            <div class="row gy-3">
                <div class="col-md-3">
                    <label class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Event Yudisium</label>
                    <select class="form-control form-select" name="period_id">
                        @foreach ($periods as $period)
                            <option value="{{ $period->id }}" @selected((int) $filters['period_id'] === $period->id)>{{ $period->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="text-sm fw-semibold text-primary-light d-inline-block mb-8">{{ $isStudent ? 'Program Studi' : 'Kategori' }}</label>
                    <select class="form-control form-select" name="category">
                        <option value="">{{ $isStudent ? 'Semua program studi' : 'Semua kategori' }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}" @selected($filters['category'] === $category->slug)>{{ $category->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Status</label>
                    <select class="form-control form-select" name="status">
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Cari</label>
                    <input class="form-control" name="q" value="{{ $filters['q'] }}" placeholder="{{ $isStudent ? 'NIM, nama, prodi' : 'Nama, kategori, catatan' }}">
                </div>
            </div>
            <div class="status-pills mt-16">
                @foreach ($statusOptions as $status => $label)
                    <a class="status-pill {{ $filters['status'] === $status ? 'active' : '' }}" href="{{ ($isStudent ? route('monitoring.mahasiswa') : route('monitoring.private')).'?'.http_build_query(array_merge(request()->except('status'), ['status' => $status])) }}">{{ $label }}</a>
                @endforeach
                <button class="btn btn-primary-600 btn-sm ms-auto" type="submit"><i class="ri-search-line"></i> Terapkan</button>
            </div>
        </form>
        </div>
    </div>

    <div class="card shadow-1 radius-12 bg-base monitor-panel">
        <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center justify-content-between monitor-panel-head">
            <h6 class="text-lg fw-semibold mb-0">Data Live</h6>
            <span class="text-sm text-secondary-light" id="lastSync">Sinkronisasi awal</span>
        </div>
        <div class="card-body p-20">
        <div class="monitor-toolbar">
            <div>
                <strong id="visibleCount">{{ number_format($resultRows->count()) }}</strong>
                <span class="text-secondary-light">baris tampil</span>
            </div>
            <button class="sound-btn" type="button" id="soundToggle" title="Suara notifikasi" aria-label="Suara notifikasi"><i class="fa fa-volume-off"></i></button>
        </div>
        <div class="monitor-list" id="monitorRows"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets-template/assets/vendor/toastr/toastr.js') }}"></script>
<script>
    (() => {
      const app = document.getElementById("monitorApp");
      if (!app) return;

      const liveUrl = app.dataset.liveUrl;
      const monitorType = app.dataset.type;
      const rowContainer = document.getElementById("monitorRows");
      const lastSync = document.getElementById("lastSync");
      const visibleCount = document.getElementById("visibleCount");
      const soundToggle = document.getElementById("soundToggle");
      const numberFormat = new Intl.NumberFormat("id-ID");
      let rows = @json($resultRows->values());
      let knownState = new Map();
      let soundEnabled = false;
      let audioContext = null;
      let initialized = false;

      const statusClass = (status) => {
        if (status === "attending") return "good";
        if (status === "declined") return "bad";
        if (status === "represented") return "warn";
        return "warn";
      };

      const escapeHtml = (value) => String(value ?? "").replace(/[&<>"']/g, (char) => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;",
      }[char]));

      const playBeep = () => {
        if (!soundEnabled) return;
        audioContext = audioContext || new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = audioContext.createOscillator();
        const gain = audioContext.createGain();
        oscillator.type = "sine";
        oscillator.frequency.setValueAtTime(880, audioContext.currentTime);
        gain.gain.setValueAtTime(0.0001, audioContext.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.12, audioContext.currentTime + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, audioContext.currentTime + 0.22);
        oscillator.connect(gain);
        gain.connect(audioContext.destination);
        oscillator.start();
        oscillator.stop(audioContext.currentTime + 0.24);
      };

      const showToast = (row, message, variant = "success") => {
        if (!window.toastr) return;

        toastr.options = {
          closeButton: true,
          progressBar: true,
          newestOnTop: true,
          preventDuplicates: false,
          positionClass: "toast-top-right",
          timeOut: 5200,
          extendedTimeOut: 1200,
          showDuration: 220,
          hideDuration: 220,
        };

        const detail = `${escapeHtml(row.name)} - ${escapeHtml(row.category || row.context || "-")}`;
        toastr[variant](`<span>${detail}</span>`, escapeHtml(message));
      };

      const rowSignature = (row) => `${row.rsvp_status}|${row.responded_at || ""}|${row.checked_in ? "1" : "0"}|${row.checked_in_at || ""}|${row.has_signature ? "1" : "0"}`;

      const detectChanges = (nextRows) => {
        const changed = new Set();
        nextRows.forEach((row) => {
          const signature = rowSignature(row);
          const previous = knownState.get(row.id);
          if (initialized && previous && previous !== signature) {
            changed.add(row.id);
            if (row.rsvp_status === "attending") showToast(row, "Konfirmasi hadir baru masuk", "success");
            if (row.rsvp_status === "declined") showToast(row, "Konfirmasi berhalangan baru masuk", "warning");
            if (row.rsvp_status === "represented") showToast(row, "Konfirmasi diwakilkan baru masuk", "info");
            if (monitorType === "mahasiswa" && row.checked_in) showToast(row, "Check-in baru tercatat", "info");
            playBeep();
          }
          knownState.set(row.id, signature);
        });
        initialized = true;
        return changed;
      };

      const renderSummary = (summary) => {
        Object.entries(summary).forEach(([key, value]) => {
          const node = document.querySelector(`[data-stat="${key}"]`);
          if (node) node.textContent = numberFormat.format(value);
        });
        const respondedRate = document.querySelector("[data-rate='responded']");
        if (respondedRate) respondedRate.textContent = `${summary.responded_rate}% sudah merespons`;
      };

      const groupStudentRows = (items) => {
        const groups = new Map();
        items.forEach((row) => {
          const key = row.study_program_key || "tanpa-prodi";
          if (!groups.has(key)) {
            groups.set(key, {
              title: row.study_program_name || row.context || "Tanpa Program Studi",
              code: row.study_program_code || "",
              rows: [],
            });
          }
          groups.get(key).rows.push(row);
        });
        return Array.from(groups.values());
      };

      const signatureFileName = (row) => {
        const slug = String(row.nim || row.id || "mahasiswa")
          .toLowerCase()
          .replace(/[^a-z0-9]+/g, "-")
          .replace(/^-+|-+$/g, "");

        return `ttd-${slug || "mahasiswa"}.png`;
      };

      const signaturePreviewHtml = (row) => {
        if (!row.has_signature || !row.signature_url) {
          return `<span class="signature-empty">Belum ada</span>`;
        }

        const fileName = signatureFileName(row);
        const label = escapeHtml(row.signature_label || "Tanda tangan");

        return `
          <div class="signature-preview">
            <span class="signature-preview-label">${label}</span>
            <a href="${escapeHtml(row.signature_url)}" target="_blank" rel="noopener" title="Buka ${label}" download="${escapeHtml(fileName)}">
              <img src="${escapeHtml(row.signature_url)}" alt="${label} ${escapeHtml(row.name)}">
            </a>
            <button type="button" class="signature-download-link" data-signature-download data-url="${escapeHtml(row.signature_url)}" data-file-name="${escapeHtml(fileName)}">Unduh</button>
          </div>
        `;
      };

      const rowHtml = (row, changed) => {
        const positions = Array.isArray(row.positions) && row.positions.length
          ? row.positions
          : [row.context || "-"];
        const categories = Array.isArray(row.categories) && row.categories.length
          ? row.categories
          : [row.category || "-"];
        const secondary = monitorType === "mahasiswa"
          ? `<div>
              <span class="badge-soft">${escapeHtml(row.context)}</span>
              ${row.note ? `<div class="row-muted">${escapeHtml(row.note)}</div>` : ""}
            </div>`
          : `<div class="row-badges">${categories.map((title) => `<span class="badge-soft">${escapeHtml(title)}</span>`).join("")}</div>`;
        const checkinColumn = monitorType === "mahasiswa"
          ? `<div>
              <span class="badge-soft ${row.checked_in ? "good" : ""}">${row.checked_in ? "Sudah check-in" : "Belum check-in"}</span>
              <div class="row-muted">${escapeHtml(row.checked_in_at_label)}</div>
            </div>`
          : "";
        const signatureColumn = signaturePreviewHtml(row);
        const meta = monitorType === "mahasiswa"
          ? `${row.sequence_number || "-"} / ${escapeHtml(row.nim || "-")}`
          : positions.map((position) => `<small class="d-block">${escapeHtml(position)}</small>`).join("");
        const rowClass = monitorType === "mahasiswa" ? "is-student" : "is-private";

        return `
          <div class="monitor-row ${rowClass} ${changed.has(row.id) ? "is-new" : ""}">
            <div class="row-name">
              <strong>${escapeHtml(row.name)}</strong>
              ${monitorType === "mahasiswa" ? `<small class="d-block">${meta}</small>` : meta}
            </div>
            ${secondary}
            <div>
              <span class="badge-soft ${statusClass(row.rsvp_status)}">${escapeHtml(row.rsvp_label)}</span>
              <div class="row-muted">${escapeHtml(row.responded_at_label)}</div>
            </div>
            ${checkinColumn}
            ${signatureColumn}
          </div>
        `;
      };

      const renderRows = (changed = new Set()) => {
        visibleCount.textContent = numberFormat.format(rows.length);
        if (!rows.length) {
          rowContainer.innerHTML = '<div class="monitor-empty">Belum ada data sesuai filter.</div>';
          return;
        }

        if (monitorType !== "mahasiswa") {
          rowContainer.innerHTML = rows.map((row) => rowHtml(row, changed)).join("");
          return;
        }

        rowContainer.innerHTML = groupStudentRows(rows).map((group) => {
          const total = group.rows.length;
          const checkedIn = group.rows.filter((row) => row.checked_in).length;
          const confirmed = group.rows.filter((row) => row.rsvp_status !== "pending").length;
          return `
            <section class="program-section">
              <div class="program-section-head">
                <div>
                  <span>Program Studi</span>
                  <h3>${escapeHtml(group.title)}</h3>
                </div>
                <div class="program-section-meta">
                  <strong>${numberFormat.format(total)}</strong> mahasiswa
                  <span>${numberFormat.format(confirmed)} konfirmasi</span>
                  <span>${numberFormat.format(checkedIn)} check-in</span>
                </div>
              </div>
              <div class="program-section-body">
                <div class="monitor-columns-head is-student" aria-hidden="true">
                  <span>Nama</span>
                  <span>Program studi</span>
                  <span>Konfirmasi</span>
                  <span>Check-in</span>
                  <span>Tanda tangan PNG</span>
                </div>
                ${group.rows.map((row) => rowHtml(row, changed)).join("")}
              </div>
            </section>
          `;
        }).join("");
      };

      const poll = async () => {
        try {
          const response = await fetch(liveUrl, { headers: { "Accept": "application/json" } });
          if (!response.ok) throw new Error("Live request failed");
          const payload = await response.json();
          rows = payload.rows || [];
          const changed = detectChanges(rows);
          renderSummary(payload.summary || {});
          renderRows(changed);
          lastSync.textContent = `Terakhir sinkron ${new Date().toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit", second: "2-digit" })}`;
        } catch (error) {
          lastSync.textContent = "Live terputus, mencoba ulang...";
        }
      };

      soundToggle?.addEventListener("click", async () => {
        soundEnabled = !soundEnabled;
        soundToggle.classList.toggle("is-on", soundEnabled);
        soundToggle.innerHTML = soundEnabled
          ? '<i class="fa fa-volume-up"></i>'
          : '<i class="fa fa-volume-off"></i>';
        soundToggle.setAttribute("aria-label", soundEnabled ? "Suara notifikasi aktif" : "Suara notifikasi");
        soundToggle.setAttribute("title", soundEnabled ? "Suara notifikasi aktif" : "Suara notifikasi");
        if (soundEnabled) {
          audioContext = audioContext || new (window.AudioContext || window.webkitAudioContext)();
          await audioContext.resume();
          playBeep();
        }
      });

      const savePngBlob = async (blob, fileName) => {
        const type = blob.type || "image/png";
        const extension = type.includes("jpeg") || type.includes("jpg") ? "jpg" : "png";
        const name = String(fileName || "unduhan.png").replace(/\.(png|jpe?g)$/i, "") + "." + extension;
        const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent);

        if (isIOS && navigator.share && navigator.canShare) {
          try {
            const file = new File([blob], name, { type });
            if (navigator.canShare({ files: [file] })) {
              await navigator.share({ files: [file], title: name });
              return;
            }
          } catch (error) {
            // Fall through to anchor download.
          }
        }

        const url = URL.createObjectURL(blob);
        const link = document.createElement("a");
        link.href = url;
        link.download = name;
        if (isIOS) {
          link.target = "_blank";
          link.rel = "noopener";
        }
        document.body.appendChild(link);
        link.click();
        window.setTimeout(() => {
          URL.revokeObjectURL(url);
          link.remove();
        }, 2000);
      };

      document.addEventListener("click", async (event) => {
        const button = event.target.closest("[data-signature-download]");
        if (!button) return;

        event.preventDefault();
        const baseUrl = button.dataset.url || "";
        const fileName = button.dataset.fileName || "ttd.png";
        if (!baseUrl) return;

        const downloadUrl = baseUrl + (baseUrl.includes("?") ? "&" : "?") + "download=1";

        try {
          const response = await fetch(downloadUrl, {
            credentials: "same-origin",
            headers: { Accept: "image/jpeg,image/png" },
          });
          if (!response.ok) throw new Error("download failed");
          const blob = await response.blob();
          await savePngBlob(blob, fileName);
        } catch (error) {
          window.open(downloadUrl, "_blank", "noopener");
        }
      });

      detectChanges(rows);
      renderRows();
      poll();
      window.setInterval(poll, 6000);
    })();
</script>
@endpush
