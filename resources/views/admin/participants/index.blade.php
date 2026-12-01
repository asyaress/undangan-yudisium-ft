{{-- Daftar: edudash/student-list | Form/import: edudash/add-new-student | Tab: edudash/student-details | Modal: edudash/class-list --}}
@extends('layouts.dashboard')

@section('title', 'Mahasiswa')
@section('breadcrumb_parent', 'Data Undangan')
@section('breadcrumb_active', 'Mahasiswa')
@php
    $tab = request('tab', 'list');
    if (! in_array($tab, ['list', 'add', 'import'], true)) {
        $tab = 'list';
    }
    $rsvpRate = $stats['total'] > 0 ? round($stats['attending'] / $stats['total'] * 100) : 0;
    $checkinRate = $stats['total'] > 0 ? round($stats['checked_in'] / $stats['total'] * 100) : 0;
@endphp

@push('head')
    <style>
        .participant-prodi-nav { display: flex; flex-wrap: wrap; gap: 6px; }
        .participant-prodi-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border: 1px solid #e5e7eb; border-radius: 999px; font-size: 0.8rem; color: #4b5563; background: #fff; }
        .participant-prodi-chip strong { color: #111827; }
        .participant-prodi-chip:hover { border-color: #14b8a6; color: #0f766e; }
        .participant-sections { display: grid; gap: 16px; }
        .participant-sections .program-section { border: 1px solid #e5e7eb; border-radius: 14px; background: #fff; overflow: hidden; scroll-margin-top: 90px; }
        .participant-sections .program-section-head { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 12px 16px; background: #fafafa; border-bottom: 1px solid #eef0f4; }
        .participant-sections .program-section-title { margin: 0; color: #111827; font-size: 1rem; font-weight: 800; line-height: 1.3; }
        .participant-sections .program-section-label { color: #6b7280; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; }
        .participant-sections .program-section-meta { display: flex; gap: 12px; flex-wrap: wrap; color: #6b7280; font-size: 0.84rem; font-weight: 700; }
        .participant-sections .program-section-meta strong { color: #111827; }
        @media (max-width: 575px) {
            .participant-sections .program-section-head { flex-direction: column; align-items: stretch; }
        }
    </style>
@endpush

@section('page_actions')
    @if ($period)
        @if ($tab === 'list')
            <a href="{{ request()->fullUrlWithQuery(['tab' => 'import']) }}" class="btn btn-outline-primary-600 d-flex align-items-center gap-2">
                <i class="ri-file-excel-2-line"></i> Import Excel
            </a>
            <a href="{{ request()->fullUrlWithQuery(['tab' => 'add']) }}" class="btn btn-primary-600 d-flex align-items-center gap-2">
                <i class="ri-user-add-line"></i> Tambah Mahasiswa
            </a>
        @else
            <a href="{{ request()->fullUrlWithQuery(['tab' => 'list']) }}" class="btn btn-outline-secondary d-flex align-items-center gap-2">
                <i class="ri-arrow-left-line"></i> Kembali
            </a>
        @endif
    @endif
@endsection

@section('content')
@include('layouts.partials.block-header')

@if (! $period)
    <div class="card shadow-1 radius-8">
        <div class="card-body p-0">
            @include('admin.partials.empty-state', [
                'icon' => 'ri-calendar-event-line',
                'title' => 'Belum ada event',
                'text' => 'Buat event yudisium terlebih dahulu sebelum mengisi data mahasiswa.',
                'ctaUrl' => route('admin.events.create'),
                'ctaLabel' => 'Buat Event',
            ])
        </div>
    </div>
@else
@if ($tab === 'add')
    <div class="shadow-1 radius-12 bg-base h-100 overflow-hidden">
        <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center justify-content-between">
            <div>
                <h6 class="text-lg fw-semibold mb-0">Tambah mahasiswa</h6>
                <p class="text-sm text-secondary-light mb-0 mt-4">Kolom bertanda <span class="text-danger-600">*</span> wajib diisi. Data langsung masuk ke <strong>{{ $period->name }}</strong>.</p>
            </div>
        </div>
        <div class="card-body p-20">
            @if ($studyPrograms->isEmpty())
                <p class="text-secondary-light mb-16">Belum ada program studi aktif. Tambahkan dulu agar mahasiswa bisa dikelompokkan.</p>
                <a href="{{ route('admin.study-programs.index') }}" class="btn btn-primary-600 d-inline-flex align-items-center gap-2">
                    <i class="ri-add-line"></i> Kelola Program Studi
                </a>
            @else
                <form method="post" action="{{ route('admin.participants.store') }}">
                    @csrf
                    <input type="hidden" name="period_id" value="{{ $period->id }}">
                    <div class="row gy-3">
                        <div class="col-md-4">
                            <label class="text-sm fw-semibold text-primary-light d-inline-block mb-8">NIM <span class="text-danger-600">*</span></label>
                            <input class="form-control @error('nim') is-invalid @enderror" name="nim" value="{{ old('nim') }}" inputmode="numeric" pattern="[0-9]*" autocomplete="off" data-numeric-only required autofocus>
                            @error('nim')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-8">
                            <label class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Nama lengkap <span class="text-danger-600">*</span></label>
                            <input class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-8">
                            <label class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Program studi <span class="text-danger-600">*</span></label>
                            <select class="form-control form-select @error('study_program_id') is-invalid @enderror" name="study_program_id" required>
                                <option value="">Pilih program studi</option>
                                @foreach ($studyPrograms as $program)
                                    <option value="{{ $program->id }}" @selected((int) old('study_program_id') === $program->id)>{{ $program->code }} · {{ $program->name }}</option>
                                @endforeach
                            </select>
                            @error('study_program_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="text-sm fw-semibold text-primary-light d-inline-block mb-8">No. urut</label>
                            <input class="form-control @error('sequence_number') is-invalid @enderror" name="sequence_number" type="number" min="1" value="{{ old('sequence_number') }}" placeholder="Otomatis">
                            @error('sequence_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <details class="mt-16" @if (old('birth_date') || old('email') || old('phone')) open @endif>
                        <summary class="fw-semibold text-primary-600" style="cursor:pointer">Data tambahan (opsional)</summary>
                        <div class="row gy-3 mt-1">
                            <div class="col-md-4">
                                <label class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Tanggal lahir</label>
                                <input class="form-control @error('birth_date') is-invalid @enderror" name="birth_date" type="date" value="{{ old('birth_date') }}">
                                @error('birth_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Email</label>
                                <input class="form-control @error('email') is-invalid @enderror" name="email" type="email" value="{{ old('email') }}">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="text-sm fw-semibold text-primary-light d-inline-block mb-8">No. WhatsApp</label>
                                <input class="form-control @error('phone') is-invalid @enderror" name="phone" value="{{ old('phone') }}" inputmode="tel">
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </details>

                    <div class="d-flex align-items-center justify-content-center gap-3 mt-24">
                        <a href="{{ request()->fullUrlWithQuery(['tab' => 'list']) }}" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-40 py-11 radius-8">Batal</a>
                        <button class="btn btn-primary-600 border border-primary-600 text-md px-24 py-12 radius-8" type="submit">
                            <i class="ri-save-line"></i> Simpan
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
@elseif ($tab === 'import')
    @if (session('import_errors'))
        <div class="alert alert-warning mb-24" role="alert">
            <strong>Beberapa baris tidak tersimpan:</strong>
            <ul class="mb-0 mt-2">
                @foreach (session('import_errors') as $importError)
                    <li>{{ $importError }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row gy-4 mb-24">
        <div class="col-lg-4">
            <div class="shadow-1 radius-12 bg-base h-100 overflow-hidden">
                <div class="card-header border-bottom bg-base py-16 px-24">
                    <h6 class="text-lg fw-semibold mb-0"><span class="bg-primary-50 text-primary-600 px-10 py-4 radius-4 me-8">1</span> Siapkan file</h6>
                </div>
                <div class="card-body p-20">
                    <p class="text-secondary-light mb-16">Pakai file absensi per prodi dari akademik, atau unduh template standar.</p>
                    <a class="btn btn-outline-primary-600 btn-sm d-inline-flex align-items-center gap-2" href="{{ route('admin.participants.template') }}">
                        <i class="ri-download-2-line"></i> Unduh template
                    </a>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="shadow-1 radius-12 bg-base h-100 overflow-hidden">
                <div class="card-header border-bottom bg-base py-16 px-24">
                    <h6 class="text-lg fw-semibold mb-0"><span class="bg-primary-50 text-primary-600 px-10 py-4 radius-4 me-8">2</span> Periksa isinya</h6>
                </div>
                <div class="card-body p-20">
                    <p class="text-secondary-light mb-0">Minimal ada NIM dan nama. Prodi dikenali dari kode atau nama (lihat daftar di bawah). Tanggal lahir boleh kosong.</p>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="shadow-1 radius-12 bg-base h-100 overflow-hidden">
                <div class="card-header border-bottom bg-base py-16 px-24">
                    <h6 class="text-lg fw-semibold mb-0"><span class="bg-primary-50 text-primary-600 px-10 py-4 radius-4 me-8">3</span> Upload ke event ini</h6>
                </div>
                <div class="card-body p-20">
                    <form method="post" action="{{ route('admin.participants.import') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="period_id" value="{{ $period->id }}">
                        <label class="text-sm fw-semibold text-primary-light d-inline-block mb-8">File Excel <span class="text-danger-600">*</span></label>
                        <div class="drop-zone height-44-px p-4 d-flex justify-content-center align-items-center text-center fw-medium text-md cursor-pointer border border-neutral-400 radius-8 border-dashed bg-hover-neutral-200 mb-16">
                            <span class="drop-zone__prompt">Seret & lepas file di sini atau klik</span>
                            <input type="file" name="file" class="drop-zone__input" accept=".xlsx" required>
                        </div>
                        <button class="btn btn-primary-600 btn-sm d-inline-flex align-items-center gap-2" type="submit">
                            <i class="ri-upload-2-line"></i> Import sekarang
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="alert alert-info d-flex gap-2 align-items-start mb-24" role="alert">
        <i class="ri-information-line mt-1"></i>
        <span>Import <strong>menambah dan memperbarui</strong> data berdasarkan NIM. Mahasiswa yang sudah ada tidak dihapus walau tidak tercantum di file.</span>
    </div>

    @if ($studyPrograms->isNotEmpty())
        <div class="shadow-1 radius-12 bg-base overflow-hidden">
            <div class="card-header border-bottom bg-base py-16 px-24">
                <h6 class="text-lg fw-semibold mb-0">Kode program studi</h6>
                <p class="text-sm text-secondary-light mb-0 mt-4">Gunakan kode ini di kolom prodi bila memakai template.</p>
            </div>
            <div class="card-body p-20">
                <div class="row g-2">
                    @foreach ($studyPrograms as $program)
                        <div class="col-md-4 col-sm-6">
                            <div class="d-flex align-items-center gap-2 px-12 py-10 radius-8 border border-neutral-200">
                                <span class="bg-neutral-100 text-secondary-light text-xs fw-semibold px-8 py-2 radius-4">{{ $program->code }}</span>
                                <span class="text-sm text-primary-light">{{ $program->name }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
@else
    <div class="card h-100 basic-data-table">
        <div class="card-body p-0 dataTable-wrapper">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-8 px-16 py-8 border-bottom border-neutral-200">
                <div class="d-flex flex-wrap align-items-center gap-8 flex-grow-1">
                    <span class="bg-neutral-100 text-primary-light px-10 py-4 radius-8 text-sm"><strong>{{ number_format($stats['total']) }}</strong> · {{ $rsvpRate }}% hadir · {{ $checkinRate }}% check-in</span>
                    @if ($studentInvitationUrl)
                        <textarea id="studentInvitationUrl" class="d-none" readonly>{{ $studentInvitationUrl }}</textarea>
                        <button class="btn btn-outline-primary-600 btn-sm" type="button" data-copy="studentInvitationUrl">
                            <i class="ri-file-copy-line"></i> Salin link
                        </button>
                        <a class="btn btn-outline-success-600 btn-sm" href="https://web.whatsapp.com/" target="wa_web_admin" rel="noopener" title="Buka satu tab WhatsApp Web">
                            <i class="ri-whatsapp-line"></i> Buka WA Web
                        </a>
                    @else
                        <span class="bg-warning-100 text-warning-600 px-10 py-4 radius-4 text-sm">Link NIM belum siap</span>
                    @endif
                    <div class="d-none align-items-center gap-8" data-bulk-actions>
                        <span class="text-sm text-secondary-light"><span data-selected-count>0</span> dipilih</span>
                        <button class="btn btn-outline-danger-600 btn-sm" type="button" data-confirm-delete data-bulk-delete data-bs-toggle="modal" data-bs-target="#participantBulkDeleteModal">
                            <i class="ri-delete-bin-6-line"></i> Hapus
                        </button>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-8">
                    <div class="navbar-search dt-search m-0">
                        <input type="text" class="dt-input bg-transparent radius-4" placeholder="Cari NIM / nama / prodi" aria-label="Cari mahasiswa" value="{{ $search }}">
                        <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                    </div>
                </div>
            </div>

            <form id="participantBulkDeleteForm" method="post" action="{{ route('admin.participants.destroy-selected') }}">
                @csrf
                @method('DELETE')
                <input type="hidden" name="period_id" value="{{ $period->id }}">
                <input type="hidden" name="q" value="{{ $search }}">
                <input type="hidden" name="only_id" value="" id="participantOnlyDeleteId">
            </form>

            @if ($participantSections->isEmpty())
                @include('admin.partials.empty-state', [
                    'icon' => 'ri-graduation-cap-line',
                    'title' => $search !== '' ? 'Tidak ada mahasiswa yang cocok' : 'Belum ada mahasiswa',
                    'text' => $search !== '' ? 'Coba kata kunci lain.' : 'Cara tercepat: import file Excel absensi dari akademik.',
                    'ctaUrl' => request()->fullUrlWithQuery(['tab' => 'import']),
                    'ctaLabel' => 'Import Excel',
                ])
            @else
                <div class="participant-prodi-nav px-16 py-10 border-bottom border-neutral-200">
                    @foreach ($participantSections as $section)
                        <a href="#prodi-{{ $loop->index }}" class="participant-prodi-chip" data-prodi-chip="{{ $loop->index }}">
                            {{ $section['name'] }} <strong>{{ $section['participants']->count() }}</strong>
                        </a>
                    @endforeach
                </div>

                <div class="participant-sections p-16" id="participantSections">
                    @foreach ($participantSections as $section)
                        @php
                            $sectionIndex = $loop->index;
                            $sectionConfirmed = $section['participants']->where('rsvp_status', '!=', 'pending')->count();
                        @endphp
                        <section class="program-section" id="prodi-{{ $sectionIndex }}" data-prodi-section="{{ $sectionIndex }}">
                            <div class="program-section-head">
                                <div class="d-flex align-items-center gap-12">
                                    <div class="form-check style-check d-flex align-items-center m-0">
                                        <input type="checkbox" class="form-check-input" data-check-section="prodi-{{ $sectionIndex }}" aria-label="Pilih semua {{ $section['name'] }}">
                                    </div>
                                    <div>
                                        <span class="program-section-label">Program Studi{{ $section['code'] ? ' · '.$section['code'] : '' }}</span>
                                        <p class="program-section-title">{{ $section['name'] }}</p>
                                    </div>
                                </div>
                                <div class="program-section-meta">
                                    <span><strong data-prodi-count>{{ number_format($section['participants']->count()) }}</strong> mahasiswa</span>
                                    <span>{{ number_format($sectionConfirmed) }} konfirmasi</span>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table bordered-table mb-0">
                                    <thead>
                                        <tr>
                                            <th scope="col" style="width:42px;"></th>
                                            <th scope="col" style="width:60px;">No</th>
                                            <th scope="col">NIM</th>
                                            <th scope="col">Nama</th>
                                            <th scope="col">Tanggal lahir</th>
                                            <th scope="col">Konfirmasi</th>
                                            <th scope="col" class="text-end">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($section['participants'] as $participant)
                                            <tr data-participant-row data-search="{{ \Illuminate\Support\Str::lower($participant->nim.' '.$participant->name.' '.$section['name'].' '.$section['code']) }}">
                                                <td>
                                                    <div class="form-check style-check d-flex align-items-center">
                                                        <input type="checkbox" name="ids[]" value="{{ $participant->id }}" form="participantBulkDeleteForm" data-check-item="participant" data-section-item="prodi-{{ $sectionIndex }}" class="form-check-input" aria-label="Pilih {{ $participant->name }}">
                                                    </div>
                                                </td>
                                                <td>{{ $participant->sequence_number ?: $loop->iteration }}</td>
                                                <td><span class="text-primary-600">{{ $participant->nim ?: '-' }}</span></td>
                                                <td><span class="fw-medium">{{ $participant->name }}</span></td>
                                                <td>{{ $participant->birth_date?->copy()->locale('id')->translatedFormat('d M Y') ?: '-' }}</td>
                                                <td>
                                                    @if ($participant->rsvp_status === 'attending')
                                                        <span class="bg-success-100 text-success-600 px-16 py-4 radius-4 fw-medium text-sm">Hadir</span>
                                                    @elseif ($participant->rsvp_status === 'declined')
                                                        <span class="bg-danger-100 text-danger-600 px-16 py-4 radius-4 fw-medium text-sm">Berhalangan</span>
                                                    @elseif ($participant->rsvp_status === 'represented')
                                                        <span class="bg-info-100 text-info-600 px-16 py-4 radius-4 fw-medium text-sm">Diwakilkan</span>
                                                    @else
                                                        <span class="bg-warning-100 text-warning-600 px-16 py-4 radius-4 fw-medium text-sm">Belum</span>
                                                    @endif
                                                </td>
                                                <td class="text-end">
                                                    <div class="dropdown">
                                                        <button type="button" class="text-primary-light text-xl" data-bs-toggle="dropdown" aria-label="Aksi {{ $participant->name }}">
                                                            <iconify-icon icon="tabler:dots-vertical"></iconify-icon>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end border p-12">
                                                            @if ($participant->rsvp_status && $participant->rsvp_status !== 'pending')
                                                                <li>
                                                                    <button type="button" class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 py-6 d-flex align-items-center gap-2"
                                                                        data-reset-rsvp="{{ route('admin.participants.reset-rsvp', $participant) }}"
                                                                        data-reset-name="{{ $participant->name }}"
                                                                        data-reset-status="{{ match ($participant->rsvp_status) { 'attending' => 'Hadir', 'declined' => 'Berhalangan', 'represented' => 'Diwakilkan', default => $participant->rsvp_status } }}"
                                                                        data-bs-toggle="modal" data-bs-target="#participantResetRsvpModal">
                                                                        <i class="ri-restart-line"></i> Reset konfirmasi
                                                                    </button>
                                                                </li>
                                                            @endif
                                                            <li>
                                                                <button type="button" class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 py-6 text-danger-600" data-delete-participant="{{ $participant->id }}" data-bs-toggle="modal" data-bs-target="#participantDeleteModal">
                                                                    <i class="ri-delete-bin-6-line"></i> Hapus
                                                                </button>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    @endforeach
                    <div class="text-center text-secondary-light py-24 d-none" data-participant-empty>Tidak ditemukan.</div>
                </div>
            @endif
        </div>
    </div>

    <form id="participantResetRsvpForm" method="post" action="" class="d-none">
        @csrf
        <input type="hidden" name="q" value="{{ $search }}">
    </form>

    <div class="modal fade" id="participantResetRsvpModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered max-w-340-px">
            <div class="modal-content radius-16 bg-base">
                <div class="modal-body pt-32 px-36 pb-24 text-center">
                    <span class="mb-16 fs-1 line-height-1 text-warning-600">
                        <i class="ri-restart-line"></i>
                    </span>
                    <h6 class="text-lg fw-semibold text-primary-light mb-8">Reset konfirmasi kehadiran?</h6>
                    <p class="text-secondary-light mb-0">
                        <strong class="text-primary-light" data-reset-name-label></strong>
                        saat ini <strong data-reset-status-label></strong>.
                        Status kembali ke <strong>Belum</strong>, alasan dan tanda tangan dihapus. Mahasiswa bisa konfirmasi ulang lewat link undangan.
                    </p>
                    @if ($period->rsvpIsClosed())
                        <p class="text-warning-600 text-sm mt-12 mb-0">Batas konfirmasi sudah lewat. Perpanjang di Info &amp; Jadwal Acara agar mahasiswa bisa mengisi ulang.</p>
                    @endif
                    <div class="d-flex align-items-center justify-content-center gap-3 mt-24">
                        <button type="button" class="flex-grow-1 border border-neutral-400 bg-hover-neutral-200 text-secondary-light text-md px-24 py-11 radius-8" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="flex-grow-1 btn btn-warning-600 border border-warning-600 text-md px-16 py-12 radius-8" id="participantResetRsvpConfirmBtn">Ya, Reset</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="participantDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered max-w-340-px">
            <div class="modal-content radius-16 bg-base">
                <div class="modal-body pt-32 px-36 pb-24 text-center">
                    <span class="mb-16 fs-1 line-height-1 text-danger">
                        <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                    </span>
                    <h6 class="text-lg fw-semibold text-primary-light mb-0">Hapus data mahasiswa ini?</h6>
                    <p class="text-secondary-light">Tindakan ini tidak bisa dibatalkan.</p>
                    <div class="d-flex align-items-center justify-content-center gap-3 mt-24">
                        <button type="button" class="flex-grow-1 border border-neutral-400 bg-hover-neutral-200 text-secondary-light text-md px-24 py-11 radius-8" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="flex-grow-1 btn btn-danger-600 border border-danger-600 text-md px-16 py-12 radius-8" id="participantDeleteConfirmBtn">Ya, Hapus</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="participantBulkDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered max-w-340-px">
            <div class="modal-content radius-16 bg-base">
                <div class="modal-body pt-32 px-36 pb-24 text-center">
                    <span class="mb-16 fs-1 line-height-1 text-danger">
                        <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                    </span>
                    <h6 class="text-lg fw-semibold text-primary-light mb-0">Hapus data yang dipilih?</h6>
                    <p class="text-secondary-light">Tindakan ini tidak bisa dibatalkan.</p>
                    <div class="d-flex align-items-center justify-content-center gap-3 mt-24">
                        <button type="button" class="flex-grow-1 border border-neutral-400 bg-hover-neutral-200 text-secondary-light text-md px-24 py-11 radius-8" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="flex-grow-1 btn btn-danger-600 border border-danger-600 text-md px-16 py-12 radius-8" id="participantBulkDeleteConfirmBtn">Ya, Hapus</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
@endif
@endsection

@push('scripts')
    @include('admin.partials.copy-script')
    <script>
        (function () {
            var wrap = document.getElementById('participantSections');
            var input = document.querySelector('.dataTable-wrapper .dt-search .dt-input');
            if (!wrap || !input) return;
            var empty = wrap.querySelector('[data-participant-empty]');
            var apply = function () {
                var term = input.value.trim().toLowerCase();
                var anyVisible = false;
                wrap.querySelectorAll('[data-prodi-section]').forEach(function (section) {
                    var visible = 0;
                    section.querySelectorAll('[data-participant-row]').forEach(function (row) {
                        var match = term === '' || row.getAttribute('data-search').indexOf(term) !== -1;
                        row.classList.toggle('d-none', !match);
                        if (match) visible++;
                    });
                    section.classList.toggle('d-none', visible === 0);
                    var count = section.querySelector('[data-prodi-count]');
                    if (count) count.textContent = visible;
                    var chip = document.querySelector('[data-prodi-chip="' + section.getAttribute('data-prodi-section') + '"]');
                    if (chip) chip.classList.toggle('d-none', visible === 0);
                    if (visible) anyVisible = true;
                });
                if (empty) empty.classList.toggle('d-none', anyVisible);
            };
            input.addEventListener('input', apply);
            if (input.value) apply();
        })();

        (function () {
            var counter = document.querySelector('[data-selected-count]');
            var bulkActions = document.querySelector('[data-bulk-actions]');
            var refresh = function () {
                var count = document.querySelectorAll('[data-check-item="participant"]:checked').length;
                if (counter) counter.textContent = count;
                if (bulkActions) {
                    bulkActions.classList.toggle('d-none', count === 0);
                    bulkActions.classList.toggle('d-flex', count > 0);
                }
            };
            document.addEventListener('change', function (event) {
                var target = event.target;
                if (target.matches('[data-check-section]')) {
                    document.querySelectorAll('[data-section-item="' + target.getAttribute('data-check-section') + '"]').forEach(function (item) {
                        if (!item.closest('tr').classList.contains('d-none')) item.checked = target.checked;
                    });
                }
                if (target.matches('[data-check-section], [data-check-item]')) refresh();
            });
        })();

        (function () {
            var pendingDeleteId = '';
            document.querySelectorAll('[data-delete-participant]').forEach(function (button) {
                button.addEventListener('click', function () {
                    pendingDeleteId = button.getAttribute('data-delete-participant') || '';
                });
            });
            var confirmBtn = document.getElementById('participantDeleteConfirmBtn');
            if (confirmBtn) {
                confirmBtn.addEventListener('click', function () {
                    var onlyId = document.getElementById('participantOnlyDeleteId');
                    if (onlyId) onlyId.value = pendingDeleteId;
                    document.getElementById('participantBulkDeleteForm').submit();
                });
            }
            var bulkConfirmBtn = document.getElementById('participantBulkDeleteConfirmBtn');
            if (bulkConfirmBtn) {
                bulkConfirmBtn.addEventListener('click', function () {
                    var onlyId = document.getElementById('participantOnlyDeleteId');
                    if (onlyId) onlyId.value = '';
                    document.getElementById('participantBulkDeleteForm').submit();
                });
            }
        })();

        (function () {
            var form = document.getElementById('participantResetRsvpForm');
            var nameLabel = document.querySelector('[data-reset-name-label]');
            var statusLabel = document.querySelector('[data-reset-status-label]');
            document.querySelectorAll('[data-reset-rsvp]').forEach(function (button) {
                button.addEventListener('click', function () {
                    if (form) form.action = button.getAttribute('data-reset-rsvp') || '';
                    if (nameLabel) nameLabel.textContent = button.getAttribute('data-reset-name') || '';
                    if (statusLabel) statusLabel.textContent = button.getAttribute('data-reset-status') || '';
                });
            });
            var confirmBtn = document.getElementById('participantResetRsvpConfirmBtn');
            if (confirmBtn && form) {
                confirmBtn.addEventListener('click', function () {
                    if (!form.action || form.getAttribute('action') === '') return;
                    confirmBtn.disabled = true;
                    form.submit();
                });
            }
        })();

        document.querySelectorAll('[data-numeric-only]').forEach(function (input) {
            input.addEventListener('input', function () { input.value = input.value.replace(/\D/g, ''); });
        });

        document.querySelectorAll('.drop-zone__input').forEach(function (inputElement) {
            var dropZoneElement = inputElement.closest('.drop-zone');
            if (!dropZoneElement) return;
            dropZoneElement.addEventListener('click', function () { inputElement.click(); });
            inputElement.addEventListener('change', function () {
                if (inputElement.files.length) {
                    var prompt = dropZoneElement.querySelector('.drop-zone__prompt');
                    if (prompt) prompt.textContent = inputElement.files[0].name;
                }
            });
            dropZoneElement.addEventListener('dragover', function (e) {
                e.preventDefault();
                dropZoneElement.classList.add('drop-zone--over');
            });
            ['dragleave', 'dragend'].forEach(function (type) {
                dropZoneElement.addEventListener(type, function () {
                    dropZoneElement.classList.remove('drop-zone--over');
                });
            });
            dropZoneElement.addEventListener('drop', function (e) {
                e.preventDefault();
                if (e.dataTransfer.files.length) {
                    inputElement.files = e.dataTransfer.files;
                    var prompt = dropZoneElement.querySelector('.drop-zone__prompt');
                    if (prompt) prompt.textContent = e.dataTransfer.files[0].name;
                }
                dropZoneElement.classList.remove('drop-zone--over');
            });
        });
    </script>
@endpush
