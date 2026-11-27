{{-- Daftar: edudash/student-list | Tab: edudash/student-details | Import: edudash/add-new-student | Modal: edudash/class-list --}}
@extends('layouts.dashboard')

@section('title', 'Tamu Undangan')
@section('breadcrumb_parent', 'Data Undangan')
@section('breadcrumb_active', $category->title)

@section('page_actions')
    <a class="btn btn-outline-primary-600 d-flex align-items-center gap-2" href="{{ request()->fullUrlWithQuery(['tab' => 'import']) }}">
        <i class="ri-file-excel-2-line"></i> Import Excel
    </a>
    <a class="btn btn-primary-600 d-flex align-items-center gap-2" href="{{ route('admin.recipients.create', ['categorySlug' => $category->slug, 'period_id' => $periodId]) }}">
        <i class="ri-user-add-line"></i> Tambah Tamu
    </a>
@endsection

@php
    $tab = request('tab', 'list');
    if (! in_array($tab, ['list', 'import'], true)) {
        $tab = 'list';
    }

    $accessLabel = match (true) {
        $category->usesPrivateAccess() => 'Link pribadi per tamu',
        $category->usesNipAccess() => 'Masuk dengan NIP',
        $category->usesNameAccess() => 'Masuk dengan nama',
        default => 'Terbuka untuk umum',
    };

    $statusFilters = array_filter([
        '' => ['Semua', $stats['total']],
        'pending' => ['Belum', $stats['pending']],
        'attending' => ['Hadir', $stats['attending']],
        'declined' => ['Berhalangan', $stats['declined']],
        'represented' => $category->usesPrivateAccess() ? ['Diwakilkan', $stats['represented']] : null,
    ]);

    $eventName = $selectedPeriod?->name ?? 'Yudisium Fakultas Teknik';
@endphp

@section('content')
@include('layouts.partials.block-header')

@include('admin.partials.period-context', [
    'selectedId' => $periodId,
])

{{-- Satu kartu: kategori + tab Daftar/Import --}}
<div class="card radius-12 bg-base mb-16">
    <div class="card-body py-12 px-16">
        <div class="d-flex flex-wrap align-items-center gap-2 overflow-x-auto pb-8 mb-8 border-bottom border-neutral-200" role="tablist" aria-label="Kategori tamu">
            @foreach ($categoryTabs as $catTab)
                <a href="{{ route('admin.recipients.index', ['categorySlug' => $catTab['slug']]) }}"
                   class="btn btn-sm text-nowrap {{ $catTab['slug'] === $category->slug ? 'btn-primary-600' : 'btn-outline-secondary' }}">
                    {{ $catTab['title'] }}
                    <span class="ms-1 opacity-75">{{ $catTab['count'] }}</span>
                </a>
            @endforeach
        </div>
        <ul class="nav nav-pills style-three px-0 border-bottom-0" role="tablist">
            <li class="nav-item" role="presentation">
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'list']) }}" class="nav-link px-16 py-8 {{ $tab === 'list' ? 'active' : '' }}">
                    Daftar <span class="text-xs ms-1">({{ $stats['total'] }})</span>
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

@if ($tab === 'import')
    @if (session('import_errors'))
        <div class="alert alert-warning mb-16" role="alert">
            <strong>Beberapa baris tidak tersimpan:</strong>
            <ul class="mb-0 mt-2">
                @foreach (session('import_errors') as $importError)
                    <li>{{ $importError }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row gy-4">
        <div class="col-lg-4">
            <div class="shadow-1 radius-12 bg-base h-100 overflow-hidden">
                <div class="card-header border-bottom bg-base py-12 px-20">
                    <h6 class="text-md fw-semibold mb-0"><span class="bg-primary-50 text-primary-600 px-8 py-2 radius-4 me-8">1</span> Unduh template</h6>
                </div>
                <div class="card-body p-16">
                    <p class="text-secondary-light text-sm mb-12">Template khusus kategori <strong>{{ $category->title }}</strong>.</p>
                    <a class="btn btn-outline-primary-600 btn-sm d-inline-flex align-items-center gap-2" href="{{ route('admin.recipients.template', ['categorySlug' => $category->slug, 'period_id' => $periodId]) }}">
                        <i class="ri-download-2-line"></i> Unduh template
                    </a>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="shadow-1 radius-12 bg-base h-100 overflow-hidden">
                <div class="card-header border-bottom bg-base py-12 px-20">
                    <h6 class="text-md fw-semibold mb-0"><span class="bg-primary-50 text-primary-600 px-8 py-2 radius-4 me-8">2</span> Isi data tamu</h6>
                </div>
                <div class="card-body p-16">
                    <p class="text-secondary-light text-sm mb-0">
                        Satu baris satu orang. Nama wajib{{ $category->usesNipAccess() ? ', NIP angka' : '' }}. Nama yang sudah ada diperbarui.
                    </p>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="shadow-1 radius-12 bg-base h-100 overflow-hidden">
                <div class="card-header border-bottom bg-base py-12 px-20">
                    <h6 class="text-md fw-semibold mb-0"><span class="bg-primary-50 text-primary-600 px-8 py-2 radius-4 me-8">3</span> Upload file</h6>
                </div>
                <div class="card-body p-16">
                    <form method="post" action="{{ route('admin.recipients.import', $category->slug) }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="period_id" value="{{ $periodId }}">
                        <div class="drop-zone height-44-px p-4 d-flex justify-content-center align-items-center text-center fw-medium text-sm cursor-pointer border border-neutral-400 radius-8 border-dashed bg-hover-neutral-200 mb-12">
                            <span class="drop-zone__prompt">Seret file atau klik</span>
                            <input type="file" name="file" class="drop-zone__input" accept=".xlsx" required>
                        </div>
                        <button class="btn btn-primary-600 btn-sm d-inline-flex align-items-center gap-2" type="submit">
                            <i class="ri-upload-2-line"></i> Import
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@else
    <div class="card h-100 basic-data-table">
        <div class="card-body p-0 dataTable-wrapper">
            {{-- Toolbar kompak: akses + filter status + cari + length --}}
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-12 px-16 py-10 border-bottom border-neutral-200">
                <div class="d-flex flex-wrap align-items-center gap-8 flex-grow-1">
                    <span class="text-sm text-secondary-light d-none d-md-inline">
                        <i class="{{ $category->usesPrivateAccess() ? 'ri-key-2-line' : 'ri-links-line' }}"></i>
                        {{ $accessLabel }}
                    </span>
                    @if ($category->usesPrivateAccess())
                        <textarea id="bulkRecipientLinks" class="d-none" readonly>{{ $bulkLinks }}</textarea>
                        <button class="btn btn-outline-primary-600 btn-sm" type="button" data-copy="bulkRecipientLinks" @disabled($recipients->isEmpty())>
                            <i class="ri-file-copy-line"></i> Salin semua link
                        </button>
                    @else
                        <div class="d-flex gap-2 align-items-center" style="max-width: 360px; min-width: 200px;">
                            <input id="bulkRecipientLinks" class="form-control form-control-sm" value="{{ $bulkLinks }}" readonly>
                            <button class="btn btn-primary-600 btn-sm flex-shrink-0" type="button" data-copy="bulkRecipientLinks">Salin</button>
                        </div>
                    @endif
                    <span class="vr d-none d-lg-inline mx-4"></span>
                    @foreach ($statusFilters as $value => [$label, $count])
                        <a href="{{ request()->fullUrlWithQuery(['rsvp' => $value ?: null, 'tab' => 'list', 'q' => null]) }}"
                           class="btn btn-sm py-4 px-10 {{ $rsvpFilter === (string) $value ? 'btn-primary-600' : 'btn-outline-secondary' }}">
                            {{ $label }} {{ $count }}
                        </a>
                    @endforeach
                </div>
                <div class="d-flex align-items-center gap-12 flex-wrap">
                    <div class="navbar-search dt-search m-0">
                        <input type="text" class="dt-input bg-transparent radius-4" placeholder="Cari nama / jabatan..." aria-label="Cari di tabel">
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

            <form id="recipientBulkDeleteForm" method="post" action="{{ route('admin.recipients.destroy-selected', $category->slug) }}">
                @csrf
                @method('DELETE')
                <input type="hidden" name="period_id" value="{{ $periodId }}">
                <input type="hidden" name="rsvp" value="{{ $rsvpFilter }}">
                <input type="hidden" name="q" value="{{ $search }}">
            </form>

            @if ($recipients->isEmpty())
                @include('admin.partials.empty-state', [
                    'icon' => 'ri-team-line',
                    'title' => $search !== '' || $rsvpFilter !== '' ? 'Tidak ada tamu yang cocok' : 'Belum ada tamu di kategori ini',
                    'text' => $search !== '' || $rsvpFilter !== '' ? 'Ubah filter atau kata kunci pencarian.' : 'Tambah satu per satu, atau import sekaligus dari Excel.',
                    'ctaUrl' => route('admin.recipients.create', ['categorySlug' => $category->slug, 'period_id' => $periodId]),
                    'ctaLabel' => 'Tambah Tamu',
                ])
            @else
                <div class="d-flex align-items-center justify-content-between px-16 py-8 border-bottom border-neutral-200">
                    <span class="text-sm text-secondary-light"><span data-selected-count>0</span> dipilih</span>
                    <button class="btn btn-outline-danger-600 btn-sm" type="button" data-bulk-delete disabled data-bs-toggle="modal" data-bs-target="#recipientBulkDeleteModal">
                        <i class="ri-delete-bin-6-line"></i> Hapus dari kategori
                    </button>
                </div>
                <div class="p-0 table-responsive">
                    <table class="table bordered-table mb-0 data-table" id="recipientsTable">
                        <thead>
                            <tr>
                                <th scope="col" style="width:42px;">
                                    <div class="form-check style-check d-flex align-items-center">
                                        <input type="checkbox" data-check-all="recipient" class="form-check-input" aria-label="Pilih semua">
                                    </div>
                                </th>
                                <th scope="col">Tamu</th>
                                @if ($category->usesNipAccess())
                                    <th scope="col">NIP</th>
                                @endif
                                <th scope="col">Jabatan</th>
                                <th scope="col">Konfirmasi</th>
                                <th scope="col" class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recipients as $recipient)
                                @php
                                    $linkId = 'link-recipient-'.$recipient->id;
                                    $inviteUrl = $recipient->invitationUrl();
                                    $positionLabel = $recipient->positionFor($category) ?: '-';
                                    $waNumber = preg_replace('/\D/', '', (string) $recipient->phone);
                                    if (str_starts_with($waNumber, '0')) {
                                        $waNumber = '62'.substr($waNumber, 1);
                                    }
                                    $waText = 'Yth. '.$recipient->invitation_name.",\n\nDengan hormat, kami mengundang Bapak/Ibu pada acara ".$eventName.".\nUndangan dan konfirmasi kehadiran: ".$inviteUrl."\n\nTerima kasih.";
                                    $editUrl = route('admin.recipients.edit', ['categorySlug' => $category->slug, 'recipient' => $recipient, 'period_id' => $periodId]);
                                @endphp
                                <tr>
                                    <td>
                                        <div class="form-check style-check d-flex align-items-center">
                                            <input type="checkbox" name="ids[]" value="{{ $recipient->id }}" form="recipientBulkDeleteForm" data-check-item="recipient" class="form-check-input" aria-label="Pilih {{ $recipient->name }}">
                                        </div>
                                    </td>
                                    <td>
                                        <a href="{{ $editUrl }}" class="text-md fw-medium text-primary-light hover-text-primary d-block">{{ $recipient->name }}</a>
                                        @if ($recipient->invitation_name !== $recipient->name)
                                            <div class="text-sm text-secondary-light">{{ $recipient->invitation_name }}</div>
                                        @endif
                                        @if ($recipient->context_note)
                                            <div class="text-sm text-secondary-light"><i class="ri-sticky-note-line"></i> {{ $recipient->context_note }}</div>
                                        @endif
                                        <span id="{{ $linkId }}" class="d-none">{{ $inviteUrl }}</span>
                                    </td>
                                    @if ($category->usesNipAccess())
                                        <td>{{ $recipient->identifier ?: '-' }}</td>
                                    @endif
                                    <td>
                                        @forelse ($recipient->listedPositions() as $position)
                                            <div>{{ $position }}</div>
                                        @empty
                                            <div>{{ $positionLabel }}</div>
                                        @endforelse
                                    </td>
                                    <td>
                                        @if ($recipient->rsvp_status === 'attending')
                                            <span class="bg-success-100 text-success-600 px-16 py-4 radius-4 fw-medium text-sm">Hadir</span>
                                        @elseif ($recipient->rsvp_status === 'declined')
                                            <span class="bg-danger-100 text-danger-600 px-16 py-4 radius-4 fw-medium text-sm">Berhalangan</span>
                                        @elseif ($recipient->rsvp_status === 'represented')
                                            <span class="bg-info-100 text-info-600 px-16 py-4 radius-4 fw-medium text-sm">Diwakilkan</span>
                                        @else
                                            <span class="bg-warning-100 text-warning-600 px-16 py-4 radius-4 fw-medium text-sm">Belum</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        @if ($category->usesPrivateAccess())
                                            <button class="btn btn-sm btn-outline-primary-600" type="button" data-copy="{{ $linkId }}" title="Salin link pribadi">
                                                <i class="ri-file-copy-line"></i>
                                            </button>
                                            <a class="btn btn-sm btn-outline-success-600" href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener" title="Kirim lewat WhatsApp">
                                                <i class="ri-whatsapp-line"></i>
                                            </a>
                                        @endif
                                        <div class="dropdown d-inline-block">
                                            <button type="button" class="text-primary-light text-xl" data-bs-toggle="dropdown" aria-label="Aksi lain">
                                                <iconify-icon icon="tabler:dots-vertical"></iconify-icon>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end border p-12">
                                                <li>
                                                    <a class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 py-6 d-flex align-items-center gap-2" href="{{ $editUrl }}">
                                                        <i class="ri-edit-2-line"></i> Ubah data
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 py-6 d-flex align-items-center gap-2" href="{{ $inviteUrl }}" target="_blank" rel="noopener">
                                                        <i class="ri-eye-line"></i> Lihat undangan
                                                    </a>
                                                </li>
                                                <li>
                                                    <button class="dropdown-item rounded text-danger-600 bg-hover-neutral-200 py-6 d-flex align-items-center gap-2" type="button" data-delete-form="deleteRecipient{{ $recipient->id }}" data-bs-toggle="modal" data-bs-target="#recipientDeleteModal">
                                                        <i class="ri-delete-bin-6-line"></i> Hapus dari kategori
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

    @foreach ($recipients as $recipient)
        <form id="deleteRecipient{{ $recipient->id }}" method="post" action="{{ route('admin.recipients.destroy-selected', $category->slug) }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="only_id" value="{{ $recipient->id }}">
            <input type="hidden" name="period_id" value="{{ $periodId }}">
            <input type="hidden" name="rsvp" value="{{ $rsvpFilter }}">
            <input type="hidden" name="q" value="{{ $search }}">
        </form>
    @endforeach

    <div class="modal fade" id="recipientDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered max-w-340-px">
            <div class="modal-content radius-16 bg-base">
                <div class="modal-body pt-32 px-36 pb-24 text-center">
                    <span class="mb-16 fs-1 line-height-1 text-danger">
                        <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                    </span>
                    <h6 class="text-lg fw-semibold text-primary-light mb-0">Hapus tamu dari kategori ini?</h6>
                    <p class="text-secondary-light">Tindakan ini tidak bisa dibatalkan.</p>
                    <div class="d-flex align-items-center justify-content-center gap-3 mt-24">
                        <button type="button" class="flex-grow-1 border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-24 py-11 radius-8" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="flex-grow-1 btn btn-primary-600 border border-primary-600 text-md px-16 py-12 radius-8" id="recipientDeleteConfirmBtn">Ya, Hapus</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="recipientBulkDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered max-w-340-px">
            <div class="modal-content radius-16 bg-base">
                <div class="modal-body pt-32 px-36 pb-24 text-center">
                    <span class="mb-16 fs-1 line-height-1 text-danger">
                        <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                    </span>
                    <h6 class="text-lg fw-semibold text-primary-light mb-0">Hapus tamu yang dipilih dari kategori ini?</h6>
                    <p class="text-secondary-light">Tindakan ini tidak bisa dibatalkan.</p>
                    <div class="d-flex align-items-center justify-content-center gap-3 mt-24">
                        <button type="button" class="flex-grow-1 border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-24 py-11 radius-8" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="flex-grow-1 btn btn-primary-600 border border-primary-600 text-md px-16 py-12 radius-8" id="recipientBulkDeleteConfirmBtn">Ya, Hapus</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
    @include('admin.partials.copy-script')
    <script>
        $(function () {
            if (!$('#recipientsTable').length) return;

            var table = new DataTable('#recipientsTable', {
                pageLength: 10,
                lengthChange: true,
                searching: true,
                info: true,
                paging: true,
                autoWidth: false,
                order: [[1, 'asc']],
                layout: {
                    topStart: null,
                    topEnd: null,
                    bottomStart: 'info',
                    bottomEnd: 'paging'
                },
                language: {
                    lengthMenu: 'Tampilkan _MENU_',
                    info: '_START_–_END_ dari _TOTAL_ tamu',
                    infoEmpty: 'Belum ada tamu',
                    infoFiltered: '(dari _MAX_)',
                    zeroRecords: 'Tidak ditemukan',
                    paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
                },
                columnDefs: [{ orderable: false, targets: [0, -1] }]
            });

            var $wrap = $('#recipientsTable').closest('.dataTable-wrapper');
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
                var count = document.querySelectorAll('[data-check-item="recipient"]:checked').length;
                if (counter) counter.textContent = count;
                if (bulkButton) bulkButton.disabled = count === 0;
            };
            document.addEventListener('change', function (event) {
                var target = event.target;
                if (target.matches('[data-check-all]')) {
                    var group = target.getAttribute('data-check-all');
                    document.querySelectorAll('[data-check-item="' + group + '"]').forEach(function (item) {
                        item.checked = target.checked;
                    });
                }
                if (target.matches('[data-check-all], [data-check-item]')) refresh();
            });
        })();

        (function () {
            var pendingFormId = '';
            document.querySelectorAll('[data-delete-form]').forEach(function (button) {
                button.addEventListener('click', function () {
                    pendingFormId = button.getAttribute('data-delete-form') || '';
                });
            });
            var confirmBtn = document.getElementById('recipientDeleteConfirmBtn');
            if (confirmBtn) {
                confirmBtn.addEventListener('click', function () {
                    var form = pendingFormId ? document.getElementById(pendingFormId) : null;
                    if (form) form.submit();
                });
            }
            var bulkConfirmBtn = document.getElementById('recipientBulkDeleteConfirmBtn');
            if (bulkConfirmBtn) {
                bulkConfirmBtn.addEventListener('click', function () {
                    document.getElementById('recipientBulkDeleteForm').submit();
                });
            }
        })();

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
