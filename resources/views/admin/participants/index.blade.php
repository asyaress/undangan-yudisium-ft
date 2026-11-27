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
@include('admin.partials.period-context', [
    'selectedId' => $period->id,
    'previewUrl' => $studentInvitationUrl,
])

<div class="d-flex flex-wrap align-items-center gap-2 mb-16">
    <span class="bg-neutral-100 text-primary-light px-12 py-6 radius-8 text-sm"><strong>{{ number_format($stats['total']) }}</strong> yudisiawan</span>
    <span class="bg-success-50 text-success-600 px-12 py-6 radius-8 text-sm"><strong>{{ number_format($stats['attending']) }}</strong> hadir ({{ $rsvpRate }}%)</span>
    <span class="bg-primary-50 text-primary-600 px-12 py-6 radius-8 text-sm"><strong>{{ number_format($stats['checked_in']) }}</strong> check-in ({{ $checkinRate }}%)</span>
    <span class="text-sm text-secondary-light">{{ $participantSections->count() }} prodi</span>
</div>

<div class="card radius-12 bg-base mb-16">
    <div class="card-body py-8 px-16">
        <ul class="nav nav-pills style-three px-0 border-bottom-0" role="tablist">
            <li class="nav-item" role="presentation">
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'list']) }}" class="nav-link px-16 py-8 {{ $tab === 'list' ? 'active' : '' }}">
                    Daftar ({{ $stats['total'] }})
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'add']) }}" class="nav-link px-16 py-8 {{ $tab === 'add' ? 'active' : '' }}">
                    Tambah
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'import']) }}" class="nav-link px-16 py-8 border-end-0 {{ $tab === 'import' ? 'active' : '' }}">
                    Import Excel
                </a>
            </li>
        </ul>
    </div>
</div>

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
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-12 px-16 py-10 border-bottom border-neutral-200">
                <div class="d-flex flex-wrap align-items-center gap-8 flex-grow-1">
                    @if ($studentInvitationUrl)
                        <input id="studentInvitationUrl" class="form-control form-control-sm" style="max-width:280px" type="text" value="{{ $studentInvitationUrl }}" readonly>
                        <button class="btn btn-primary-600 btn-sm" type="button" data-copy="studentInvitationUrl">Salin link</button>
                    @else
                        <span class="bg-warning-100 text-warning-600 px-10 py-4 radius-4 text-sm">Link NIM belum siap</span>
                    @endif
                    <span class="text-sm text-secondary-light ms-auto"><span data-selected-count>0</span> dipilih</span>
                    <button class="btn btn-outline-danger-600 btn-sm" type="button" data-confirm-delete data-bulk-delete disabled data-bs-toggle="modal" data-bs-target="#participantBulkDeleteModal">
                        <i class="ri-delete-bin-6-line"></i> Hapus
                    </button>
                </div>
                <div class="d-flex align-items-center gap-12">
                    <div class="navbar-search dt-search m-0">
                        <input type="text" class="dt-input bg-transparent radius-4" placeholder="Cari NIM / nama / prodi" aria-label="Cari mahasiswa" value="{{ $search }}">
                        <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                    </div>
                    <div class="d-flex align-items-center gap-8 text-secondary-light text-sm">
                        <span class="d-none d-sm-inline">Tampil</span>
                        <div class="dt-length">
                            <select class="dt-input form-select form-select-sm w-auto" aria-label="Jumlah baris">
                                <option value="10" selected>10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                        </div>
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

            @php
                $flatParticipants = $participantSections->flatMap(function ($section) {
                    return $section['participants']->map(function ($participant) use ($section) {
                        $participant->section_name = $section['name'];
                        $participant->section_code = $section['code'] ?? '';
                        return $participant;
                    });
                });
            @endphp

            @if ($flatParticipants->isEmpty())
                @include('admin.partials.empty-state', [
                    'icon' => 'ri-graduation-cap-line',
                    'title' => $search !== '' ? 'Tidak ada mahasiswa yang cocok' : 'Belum ada mahasiswa',
                    'text' => $search !== '' ? 'Coba kata kunci lain.' : 'Cara tercepat: import file Excel absensi dari akademik.',
                    'ctaUrl' => request()->fullUrlWithQuery(['tab' => 'import']),
                    'ctaLabel' => 'Import Excel',
                ])
            @else
                <div class="p-0 table-responsive">
                    <table class="table bordered-table mb-0 data-table" id="participantsTable">
                        <thead>
                            <tr>
                                <th scope="col" style="width:42px;">
                                    <div class="form-check style-check d-flex align-items-center">
                                        <input type="checkbox" data-check-all="participant" data-check-section class="form-check-input" aria-label="Pilih semua">
                                    </div>
                                </th>
                                <th scope="col" style="width:60px;">No</th>
                                <th scope="col">NIM</th>
                                <th scope="col">Nama</th>
                                <th scope="col">Prodi</th>
                                <th scope="col">Tanggal lahir</th>
                                <th scope="col">Konfirmasi</th>
                                <th scope="col" class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($flatParticipants as $participant)
                                <tr>
                                    <td>
                                        <div class="form-check style-check d-flex align-items-center">
                                            <input type="checkbox" name="ids[]" value="{{ $participant->id }}" form="participantBulkDeleteForm" data-check-item="participant" class="form-check-input" aria-label="Pilih {{ $participant->name }}">
                                        </div>
                                    </td>
                                    <td>{{ $participant->sequence_number ?: $loop->iteration }}</td>
                                    <td><span class="text-primary-600">{{ $participant->nim ?: '-' }}</span></td>
                                    <td><span class="fw-medium">{{ $participant->name }}</span></td>
                                    <td>
                                        <span class="text-sm">{{ $participant->section_name }}</span>
                                        @if ($participant->section_code)
                                            <span class="text-xs text-secondary-light d-block">{{ $participant->section_code }}</span>
                                        @endif
                                    </td>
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
            @endif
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
        $(function () {
            if (!$('#participantsTable').length) return;
            var table = new DataTable('#participantsTable', {
                pageLength: 10,
                lengthChange: true,
                searching: true,
                info: true,
                paging: true,
                autoWidth: false,
                order: [[2, 'asc']],
                layout: {
                    topStart: null,
                    topEnd: null,
                    bottomStart: 'info',
                    bottomEnd: 'paging'
                },
                language: {
                    lengthMenu: 'Tampilkan _MENU_',
                    info: '_START_–_END_ dari _TOTAL_ mahasiswa',
                    infoEmpty: 'Belum ada mahasiswa',
                    zeroRecords: 'Tidak ditemukan',
                    paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
                },
                columnDefs: [{ orderable: false, targets: [0, -1] }]
            });
            var $wrap = $('#participantsTable').closest('.dataTable-wrapper');
            $wrap.find('.dt-search .dt-input').on('keyup', function () {
                table.search(this.value).draw();
            });
            $wrap.find('.dt-length .dt-input').on('change', function () {
                table.page.len(Number(this.value) || 10).draw();
            });
        });

        (function () {
            var counter = document.querySelector('[data-selected-count]');
            var bulkButton = document.querySelector('[data-bulk-delete]');
            var refresh = function () {
                var count = document.querySelectorAll('[data-check-item="participant"]:checked').length;
                if (counter) counter.textContent = count;
                if (bulkButton) bulkButton.disabled = count === 0;
            };
            document.addEventListener('change', function (event) {
                var target = event.target;
                if (target.matches('[data-check-all], [data-check-section]')) {
                    var group = target.getAttribute('data-check-all') || 'participant';
                    document.querySelectorAll('[data-check-item="' + group + '"]').forEach(function (item) {
                        item.checked = target.checked;
                    });
                }
                if (target.matches('[data-check-all], [data-check-section], [data-check-item]')) refresh();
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
