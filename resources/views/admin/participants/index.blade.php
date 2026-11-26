@extends('layouts.dashboard')

@section('title', 'Mahasiswa')
@section('breadcrumb_parent', 'Data Undangan')
@section('breadcrumb_active', 'Mahasiswa')
@section('page_subtitle', 'Daftar yudisiawan event ini. Tambah satu per satu atau import dari Excel.')

@php
    $tab = request('tab', 'list');
    if (! in_array($tab, ['list', 'add', 'import'], true)) {
        $tab = 'list';
    }
    $rsvpRate = $stats['total'] > 0 ? round($stats['attending'] / $stats['total'] * 100) : 0;
    $checkinRate = $stats['total'] > 0 ? round($stats['checked_in'] / $stats['total'] * 100) : 0;
@endphp

@section('page_actions')
    @if ($period)
        <a href="{{ request()->fullUrlWithQuery(['tab' => 'import']) }}" class="btn btn-outline-primary-600 d-flex align-items-center gap-2">
            <i class="ri-file-excel-2-line"></i> Import Excel
        </a>
        <a href="{{ request()->fullUrlWithQuery(['tab' => 'add']) }}" class="btn btn-primary-600 d-flex align-items-center gap-2">
            <i class="ri-user-add-line"></i> Tambah Mahasiswa
        </a>
    @endif
@endsection

@section('content')
@include('layouts.partials.block-header')

@if (! $period)
    <div class="ws-card">
        @include('admin.partials.empty-state', [
            'icon' => 'ri-calendar-event-line',
            'title' => 'Belum ada event',
            'text' => 'Buat event yudisium terlebih dahulu sebelum mengisi data mahasiswa.',
            'ctaUrl' => route('admin.events.create'),
            'ctaLabel' => 'Buat Event',
        ])
    </div>
@else
@include('admin.partials.period-context', [
    'selectedId' => $period->id,
    'previewUrl' => $studentInvitationUrl,
])

<div class="row gy-4 mb-24">
    <div class="col-md-4">
        <div class="ws-card ws-stat h-100">
            <div class="ws-stat__label"><i class="ri-graduation-cap-line"></i> Yudisiawan</div>
            <div class="ws-stat__value">{{ number_format($stats['total']) }}</div>
            <div class="ws-stat__note">{{ $participantSections->count() }} program studi</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="ws-card ws-stat h-100">
            <div class="ws-stat__label"><i class="ri-checkbox-circle-line"></i> Konfirmasi hadir</div>
            <div class="ws-stat__value">{{ number_format($stats['attending']) }}</div>
            <div class="ws-progress"><span style="width: {{ $rsvpRate }}%"></span></div>
            <div class="ws-stat__note">{{ $rsvpRate }}%</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="ws-card ws-stat h-100">
            <div class="ws-stat__label"><i class="ri-qr-scan-2-line"></i> Sudah check-in</div>
            <div class="ws-stat__value">{{ number_format($stats['checked_in']) }}</div>
            <div class="ws-progress"><span style="width: {{ $checkinRate }}%"></span></div>
            <div class="ws-stat__note">{{ $checkinRate }}%</div>
        </div>
    </div>
</div>

<div class="admin-tabs" role="tablist">
    <a href="{{ request()->fullUrlWithQuery(['tab' => 'list']) }}" class="{{ $tab === 'list' ? 'is-active' : '' }}">
        <i class="ri-list-check-2"></i> Daftar <span class="ws-badge">{{ $stats['total'] }}</span>
    </a>
    <a href="{{ request()->fullUrlWithQuery(['tab' => 'add']) }}" class="{{ $tab === 'add' ? 'is-active' : '' }}">
        <i class="ri-user-add-line"></i> Tambah satu per satu
    </a>
    <a href="{{ request()->fullUrlWithQuery(['tab' => 'import']) }}" class="{{ $tab === 'import' ? 'is-active' : '' }}">
        <i class="ri-file-excel-2-line"></i> Import Excel
    </a>
</div>

@if ($tab === 'add')
    <div class="ws-card">
        <div class="ws-card__head">
            <div>
                <h2 class="ws-card__title">Tambah mahasiswa</h2>
                <p class="ws-card__sub">Kolom bertanda * wajib diisi. Data langsung masuk ke <strong>{{ $period->name }}</strong>.</p>
            </div>
        </div>
        <div class="ws-card__body">
            @if ($studyPrograms->isEmpty())
                <p class="text-secondary-light mb-16">Belum ada program studi aktif. Tambahkan dulu agar mahasiswa bisa dikelompokkan.</p>
                <a href="{{ route('admin.study-programs.index') }}" class="btn btn-primary-600 d-inline-flex align-items-center gap-2">
                    <i class="ri-add-line"></i> Kelola Program Studi
                </a>
            @else
                <form method="post" action="{{ route('admin.participants.store') }}">
                    @csrf
                    <input type="hidden" name="period_id" value="{{ $period->id }}">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-primary-light">NIM *</label>
                            <input class="form-control @error('nim') is-invalid @enderror" name="nim" value="{{ old('nim') }}" inputmode="numeric" pattern="[0-9]*" autocomplete="off" data-numeric-only required autofocus>
                            @error('nim')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold text-primary-light">Nama lengkap *</label>
                            <input class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold text-primary-light">Program studi *</label>
                            <select class="form-select @error('study_program_id') is-invalid @enderror" name="study_program_id" required>
                                <option value="">Pilih program studi</option>
                                @foreach ($studyPrograms as $program)
                                    <option value="{{ $program->id }}" @selected((int) old('study_program_id') === $program->id)>{{ $program->code }} · {{ $program->name }}</option>
                                @endforeach
                            </select>
                            @error('study_program_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-primary-light">No. urut</label>
                            <input class="form-control @error('sequence_number') is-invalid @enderror" name="sequence_number" type="number" min="1" value="{{ old('sequence_number') }}" placeholder="Otomatis">
                            @error('sequence_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <details class="mt-16" @if (old('birth_date') || old('email') || old('phone')) open @endif>
                        <summary class="fw-semibold text-primary-600" style="cursor:pointer">Data tambahan (opsional)</summary>
                        <div class="row g-3 mt-1">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-primary-light">Tanggal lahir</label>
                                <input class="form-control @error('birth_date') is-invalid @enderror" name="birth_date" type="date" value="{{ old('birth_date') }}">
                                @error('birth_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-primary-light">Email</label>
                                <input class="form-control @error('email') is-invalid @enderror" name="email" type="email" value="{{ old('email') }}">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-primary-light">No. WhatsApp</label>
                                <input class="form-control @error('phone') is-invalid @enderror" name="phone" value="{{ old('phone') }}" inputmode="tel">
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </details>

                    <div class="d-flex gap-2 mt-24">
                        <button class="btn btn-primary-600 d-inline-flex align-items-center gap-2" type="submit">
                            <i class="ri-save-line"></i> Simpan
                        </button>
                        <a href="{{ request()->fullUrlWithQuery(['tab' => 'list']) }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            @endif
        </div>
    </div>
@elseif ($tab === 'import')
    @if (session('import_errors'))
        <div class="alert alert-warning">
            <strong>Beberapa baris tidak tersimpan:</strong>
            <ul class="mb-0 mt-2">
                @foreach (session('import_errors') as $importError)
                    <li>{{ $importError }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="ws-steps mb-24">
        <div class="ws-step">
            <span class="ws-step__num">1</span>
            <div class="ws-step__title">Siapkan file</div>
            <div class="ws-step__text">Pakai file absensi per prodi dari akademik, atau unduh template standar.</div>
            <a class="btn btn-outline-primary-600 btn-sm d-inline-flex align-items-center gap-2" href="{{ route('admin.participants.template') }}">
                <i class="ri-download-2-line"></i> Unduh template
            </a>
        </div>
        <div class="ws-step">
            <span class="ws-step__num">2</span>
            <div class="ws-step__title">Periksa isinya</div>
            <div class="ws-step__text">Minimal ada NIM dan nama. Prodi dikenali dari kode atau nama (lihat daftar di bawah). Tanggal lahir boleh kosong.</div>
        </div>
        <div class="ws-step">
            <span class="ws-step__num">3</span>
            <div class="ws-step__title">Upload ke event ini</div>
            <form method="post" action="{{ route('admin.participants.import') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="period_id" value="{{ $period->id }}">
                <input class="form-control form-control-sm mb-12" name="file" type="file" accept=".xlsx" required>
                <button class="btn btn-primary-600 btn-sm d-inline-flex align-items-center gap-2" type="submit">
                    <i class="ri-upload-2-line"></i> Import sekarang
                </button>
            </form>
        </div>
    </div>

    <div class="alert alert-info d-flex gap-2 align-items-start">
        <i class="ri-information-line mt-1"></i>
        <span>Import <strong>menambah dan memperbarui</strong> data berdasarkan NIM. Mahasiswa yang sudah ada tidak dihapus walau tidak tercantum di file.</span>
    </div>

    @if ($studyPrograms->isNotEmpty())
        <div class="ws-card">
            <div class="ws-card__head">
                <div>
                    <h2 class="ws-card__title">Kode program studi</h2>
                    <p class="ws-card__sub">Gunakan kode ini di kolom prodi bila memakai template.</p>
                </div>
            </div>
            <div class="ws-card__body">
                <div class="row g-2">
                    @foreach ($studyPrograms as $program)
                        <div class="col-md-4 col-sm-6">
                            <div class="d-flex align-items-center gap-2 px-12 py-10 radius-8 border border-neutral-200">
                                <span class="admin-chip admin-chip--mute">{{ $program->code }}</span>
                                <span class="text-sm text-primary-light">{{ $program->name }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
@else
    <div class="ws-card mb-24">
        <div class="ws-card__body d-flex flex-wrap align-items-center gap-3">
            <span class="ws-quick__icon"><i class="ri-links-line"></i></span>
            <div class="flex-grow-1" style="min-width:220px">
                <div class="fw-semibold text-primary-light">Link undangan mahasiswa</div>
                <div class="text-sm text-secondary-light">Satu link untuk semua yudisiawan, dibuka dengan NIM.</div>
            </div>
            @if ($studentInvitationUrl)
                <div class="d-flex gap-2 flex-grow-1" style="max-width:520px">
                    <input id="studentInvitationUrl" class="form-control form-control-sm" type="text" value="{{ $studentInvitationUrl }}" readonly>
                    <button class="btn btn-primary-600 btn-sm flex-shrink-0" type="button" data-copy="studentInvitationUrl">Salin</button>
                </div>
            @else
                <span class="admin-chip admin-chip--warn">Kategori verifikasi NIM belum dibuat</span>
            @endif
        </div>
    </div>

    <div class="ws-card">
        <div class="ws-card__head">
            <form method="get" class="d-flex flex-wrap gap-2 w-100 align-items-center">
                <input type="hidden" name="tab" value="list">
                <div class="d-flex gap-2 flex-grow-1" style="max-width:460px">
                    <input class="form-control form-control-sm" name="q" value="{{ $search }}" placeholder="Cari NIM, nama, atau prodi">
                    <button class="btn btn-outline-primary-600 btn-sm" type="submit"><i class="ri-search-line"></i></button>
                    @if ($search !== '')
                        <a href="{{ request()->fullUrlWithQuery(['q' => null]) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    @endif
                </div>
                <div class="ms-auto d-flex align-items-center gap-2">
                    <span class="text-sm text-secondary-light"><span data-selected-count>0</span> dipilih</span>
                    <button class="btn btn-outline-danger btn-sm" type="submit" form="participantBulkDeleteForm" data-confirm-delete data-bulk-delete disabled>
                        <i class="ri-delete-bin-6-line"></i> Hapus terpilih
                    </button>
                </div>
            </form>
        </div>

        <form id="participantBulkDeleteForm" method="post" action="{{ route('admin.participants.destroy-selected') }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="period_id" value="{{ $period->id }}">
            <input type="hidden" name="q" value="{{ $search }}">
            <input type="hidden" name="only_id" value="" id="participantOnlyDeleteId">
        </form>

        <div class="ws-card__body">
            @forelse ($participantSections as $section)
                <details class="participant-section mb-16" open>
                    <summary class="participant-section-head">
                        <div>
                            <span class="fw-semibold text-primary-light">{{ $section['name'] }}</span>
                            @if ($section['code'])
                                <span class="admin-muted ms-2">{{ $section['code'] }}</span>
                            @endif
                        </div>
                        <span class="admin-chip admin-chip--info">{{ $section['participants']->count() }} mahasiswa</span>
                    </summary>
                    <div class="table-responsive">
                        <table class="table bordered-table mb-0">
                            <thead>
                                <tr>
                                    <th style="width:42px;"><input type="checkbox" data-check-section class="form-check-input" aria-label="Pilih semua di prodi ini"></th>
                                    <th style="width:60px;">No</th>
                                    <th>NIM</th>
                                    <th>Nama</th>
                                    <th>Tanggal lahir</th>
                                    <th>Konfirmasi</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($section['participants'] as $participant)
                                    <tr>
                                        <td><input type="checkbox" name="ids[]" value="{{ $participant->id }}" form="participantBulkDeleteForm" data-check-item="participant" class="form-check-input" aria-label="Pilih {{ $participant->name }}"></td>
                                        <td>{{ $participant->sequence_number ?: $loop->iteration }}</td>
                                        <td class="fw-medium">{{ $participant->nim ?: '-' }}</td>
                                        <td class="admin-title">{{ $participant->name }}</td>
                                        <td>{{ $participant->birth_date?->copy()->locale('id')->translatedFormat('d M Y') ?: '-' }}</td>
                                        <td>
                                            @if ($participant->rsvp_status === 'attending')<span class="admin-chip admin-chip--ok">Hadir</span>
                                            @elseif ($participant->rsvp_status === 'declined')<span class="admin-chip" style="background:rgba(185,28,28,.12);color:#b91c1c;">Berhalangan</span>
                                            @elseif ($participant->rsvp_status === 'represented')<span class="admin-chip admin-chip--info">Diwakilkan</span>
                                            @else<span class="admin-chip admin-chip--warn">Belum</span>@endif
                                        </td>
                                        <td class="text-end">
                                            <button class="btn btn-outline-danger btn-sm" type="button" data-delete-participant="{{ $participant->id }}" title="Hapus {{ $participant->name }}">
                                                <i class="ri-delete-bin-6-line"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @empty
                @include('admin.partials.empty-state', [
                    'icon' => 'ri-graduation-cap-line',
                    'title' => $search !== '' ? 'Tidak ada mahasiswa yang cocok' : 'Belum ada mahasiswa',
                    'text' => $search !== '' ? 'Coba kata kunci lain.' : 'Cara tercepat: import file Excel absensi dari akademik.',
                    'ctaUrl' => request()->fullUrlWithQuery(['tab' => 'import']),
                    'ctaLabel' => 'Import Excel',
                ])
            @endforelse
        </div>
    </div>
@endif
@endif
@endsection

@push('head')
<style>
    .participant-section { border: 1px solid var(--border-color); border-radius: 12px; overflow: hidden; background: var(--white); }
    .participant-section-head {
        display: flex; align-items: center; justify-content: space-between; gap: 12px;
        padding: 12px 16px; background: var(--primary-50); cursor: pointer; list-style: none;
    }
    .participant-section-head::-webkit-details-marker { display: none; }
    .participant-section[open] .participant-section-head { border-bottom: 1px solid var(--border-color); }
    [data-theme=dark] .participant-section-head { background: rgba(37,161,148,.12); }
</style>
@endpush

@push('scripts')
    @include('admin.partials.copy-script')
    <script>
        (function () {
            var counter = document.querySelector('[data-selected-count]');
            var bulkButton = document.querySelector('[data-bulk-delete]');
            var refresh = function () {
                var count = document.querySelectorAll('[data-check-item="participant"]:checked').length;
                if (counter) counter.textContent = count;
                if (bulkButton) bulkButton.disabled = count === 0;
            };
            document.querySelectorAll('[data-check-section]').forEach(function (checkbox) {
                checkbox.addEventListener('change', function () {
                    var section = checkbox.closest('.participant-section');
                    if (!section) return;
                    section.querySelectorAll('[data-check-item="participant"]').forEach(function (item) {
                        item.checked = checkbox.checked;
                    });
                    refresh();
                });
            });
            document.querySelectorAll('[data-check-item="participant"]').forEach(function (item) {
                item.addEventListener('change', refresh);
            });
        })();
        document.querySelectorAll('[data-delete-participant]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (!confirm('Hapus data mahasiswa ini? Tindakan ini tidak bisa dibatalkan.')) return;
                var onlyId = document.getElementById('participantOnlyDeleteId');
                if (onlyId) onlyId.value = button.getAttribute('data-delete-participant') || '';
                document.getElementById('participantBulkDeleteForm').submit();
            });
        });
        document.querySelectorAll('[data-confirm-delete]').forEach(function (button) {
            button.addEventListener('click', function (event) {
                if (!confirm('Hapus data yang dipilih? Tindakan ini tidak bisa dibatalkan.')) event.preventDefault();
            });
        });
        document.querySelectorAll('[data-numeric-only]').forEach(function (input) {
            input.addEventListener('input', function () { input.value = input.value.replace(/\D/g, ''); });
        });
    </script>
@endpush
