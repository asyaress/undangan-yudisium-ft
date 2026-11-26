@extends('layouts.dashboard')

@section('title', 'Tamu Undangan')
@section('breadcrumb_parent', 'Data Undangan')
@section('breadcrumb_active', $category->title)
@section('page_subtitle', 'Pilih kategori, lalu tambah tamu satu per satu atau import dari Excel.')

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

    $accessHelp = match (true) {
        $category->usesPrivateAccess() => 'Setiap tamu punya link pribadi. Salin atau kirim link per orang lewat WhatsApp.',
        $category->usesNipAccess() => 'Semua tamu kategori ini memakai satu link. Mereka membuka undangan dengan memasukkan NIP.',
        $category->usesNameAccess() => 'Semua tamu kategori ini memakai satu link. Mereka membuka undangan dengan mencari nama.',
        default => 'Satu link untuk seluruh tamu kategori ini.',
    };

    $statusFilters = array_filter([
        '' => ['Semua', $stats['total']],
        'pending' => ['Belum menjawab', $stats['pending']],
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

<nav class="ws-cat-tabs" aria-label="Kategori tamu">
    @foreach ($categoryTabs as $catTab)
        <a href="{{ route('admin.recipients.index', ['categorySlug' => $catTab['slug']]) }}"
           class="ws-cat-tab {{ $catTab['slug'] === $category->slug ? 'is-active' : '' }}">
            {{ $catTab['title'] }}
            <span class="ws-cat-tab__count">{{ $catTab['count'] }}</span>
        </a>
    @endforeach
</nav>

<div class="admin-tabs" role="tablist">
    <a href="{{ request()->fullUrlWithQuery(['tab' => 'list']) }}" class="{{ $tab === 'list' ? 'is-active' : '' }}">
        <i class="ri-list-check-2"></i> Daftar tamu <span class="ws-badge">{{ $stats['total'] }}</span>
    </a>
    <a href="{{ request()->fullUrlWithQuery(['tab' => 'import']) }}" class="{{ $tab === 'import' ? 'is-active' : '' }}">
        <i class="ri-file-excel-2-line"></i> Import Excel
    </a>
</div>

@if ($tab === 'import')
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
            <div class="ws-step__title">Unduh template</div>
            <div class="ws-step__text">Template khusus kategori <strong>{{ $category->title }}</strong>, kolomnya sudah sesuai.</div>
            <a class="btn btn-outline-primary-600 btn-sm d-inline-flex align-items-center gap-2" href="{{ route('admin.recipients.template', ['categorySlug' => $category->slug, 'period_id' => $periodId]) }}">
                <i class="ri-download-2-line"></i> Unduh template
            </a>
        </div>
        <div class="ws-step">
            <span class="ws-step__num">2</span>
            <div class="ws-step__title">Isi data tamu</div>
            <div class="ws-step__text">
                Satu baris satu orang. Nama wajib diisi{{ $category->usesNipAccess() ? ', NIP wajib berupa angka' : '' }}.
                Nama yang sudah ada akan diperbarui, tidak dobel.
            </div>
        </div>
        <div class="ws-step">
            <span class="ws-step__num">3</span>
            <div class="ws-step__title">Upload file</div>
            <form method="post" action="{{ route('admin.recipients.import', $category->slug) }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="period_id" value="{{ $periodId }}">
                <input class="form-control form-control-sm mb-12" name="file" type="file" accept=".xlsx" required>
                <button class="btn btn-primary-600 btn-sm d-inline-flex align-items-center gap-2" type="submit">
                    <i class="ri-upload-2-line"></i> Import ke {{ $category->title }}
                </button>
            </form>
        </div>
    </div>
@else
    <div class="ws-card mb-24">
        <div class="ws-card__body d-flex flex-wrap align-items-center gap-3">
            <span class="ws-quick__icon"><i class="{{ $category->usesPrivateAccess() ? 'ri-key-2-line' : 'ri-links-line' }}"></i></span>
            <div class="flex-grow-1" style="min-width: 240px">
                <div class="fw-semibold text-primary-light">Cara tamu membuka undangan: {{ $accessLabel }}</div>
                <div class="text-sm text-secondary-light">{{ $accessHelp }}</div>
            </div>
            @if ($category->usesPrivateAccess())
                <textarea id="bulkRecipientLinks" class="d-none" readonly>{{ $bulkLinks }}</textarea>
                <button class="btn btn-outline-primary-600 btn-sm d-inline-flex align-items-center gap-2" type="button" data-copy="bulkRecipientLinks" @disabled($recipients->isEmpty())>
                    <i class="ri-file-copy-line"></i> Salin semua link ({{ $recipients->count() }})
                </button>
            @else
                <div class="d-flex gap-2 flex-grow-1" style="max-width: 520px">
                    <input id="bulkRecipientLinks" class="form-control form-control-sm" value="{{ $bulkLinks }}" readonly>
                    <button class="btn btn-primary-600 btn-sm flex-shrink-0" type="button" data-copy="bulkRecipientLinks">Salin link</button>
                </div>
            @endif
        </div>
    </div>

    <div class="ws-card admin-table-card">
        <div class="ws-card__head">
            <form method="get" class="d-flex flex-wrap align-items-center gap-2 w-100">
                <input type="hidden" name="tab" value="list">
                <input type="hidden" name="rsvp" value="{{ $rsvpFilter }}">
                <div class="d-flex flex-wrap gap-2 flex-grow-1">
                    @foreach ($statusFilters as $value => [$label, $count])
                        <a href="{{ request()->fullUrlWithQuery(['rsvp' => $value ?: null, 'tab' => 'list']) }}"
                           class="ws-cat-tab {{ $rsvpFilter === (string) $value ? 'is-active' : '' }}" style="padding:6px 12px">
                            {{ $label }} <span class="ws-cat-tab__count">{{ $count }}</span>
                        </a>
                    @endforeach
                </div>
                <div class="d-flex gap-2" style="min-width: min(100%, 320px)">
                    <input class="form-control form-control-sm" name="q" value="{{ $search }}" placeholder="Cari nama, NIP, atau jabatan">
                    <button class="btn btn-outline-primary-600 btn-sm" type="submit"><i class="ri-search-line"></i></button>
                </div>
            </form>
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
            <div class="d-flex align-items-center justify-content-between px-20 py-10 border-bottom border-neutral-200 bulk-bar">
                <span class="text-sm text-secondary-light"><span data-selected-count>0</span> dipilih</span>
                <button class="btn btn-outline-danger btn-sm" type="submit" form="recipientBulkDeleteForm" data-confirm-delete data-bulk-delete disabled>
                    <i class="ri-delete-bin-6-line"></i> Hapus dari kategori
                </button>
            </div>
            <div class="table-responsive">
                <table class="table bordered-table mb-0 ws-wrap-table" id="recipientsTable">
                    <thead>
                        <tr>
                            <th style="width:42px;"><input type="checkbox" data-check-all="recipient" class="form-check-input" aria-label="Pilih semua"></th>
                            <th>Tamu</th>
                            @if ($category->usesNipAccess())
                                <th>NIP</th>
                            @endif
                            <th>Jabatan</th>
                            <th>Konfirmasi</th>
                            <th class="text-end">Aksi</th>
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
                                <td><input type="checkbox" name="ids[]" value="{{ $recipient->id }}" form="recipientBulkDeleteForm" data-check-item="recipient" class="form-check-input" aria-label="Pilih {{ $recipient->name }}"></td>
                                <td>
                                    <a href="{{ $editUrl }}" class="admin-title d-block hover-text-primary">{{ $recipient->name }}</a>
                                    @if ($recipient->invitation_name !== $recipient->name)
                                        <div class="admin-muted">{{ $recipient->invitation_name }}</div>
                                    @endif
                                    @if ($recipient->context_note)
                                        <div class="admin-muted"><i class="ri-sticky-note-line"></i> {{ $recipient->context_note }}</div>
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
                                    @if ($recipient->rsvp_status === 'attending')<span class="admin-chip admin-chip--ok">Hadir</span>
                                    @elseif ($recipient->rsvp_status === 'declined')<span class="admin-chip" style="background:rgba(185,28,28,.12);color:#b91c1c;">Berhalangan</span>
                                    @elseif ($recipient->rsvp_status === 'represented')<span class="admin-chip admin-chip--info">Diwakilkan</span>
                                    @else<span class="admin-chip admin-chip--warn">Belum</span>@endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($category->usesPrivateAccess())
                                        <button class="btn btn-sm btn-outline-primary-600" type="button" data-copy="{{ $linkId }}" title="Salin link pribadi">
                                            <i class="ri-file-copy-line"></i> Link
                                        </button>
                                        <a class="btn btn-sm btn-outline-success" href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener" title="Kirim lewat WhatsApp">
                                            <i class="ri-whatsapp-line"></i>
                                        </a>
                                    @endif
                                    <div class="dropdown admin-action-menu d-inline-block">
                                        <button type="button" class="dropdown-toggle" data-bs-toggle="dropdown" aria-label="Aksi lain">
                                            <iconify-icon icon="tabler:dots-vertical" class="text-xl"></iconify-icon>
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
                                                <button class="dropdown-item rounded text-danger-600 bg-hover-neutral-200 py-6 d-flex align-items-center gap-2" type="submit" form="deleteRecipient{{ $recipient->id }}" data-confirm-delete>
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
@endif
@endsection

@push('scripts')
    @include('admin.partials.copy-script')
    <script>
        $(function () {
            if (!$('#recipientsTable').length) return;
            $('#recipientsTable').DataTable({
                pageLength: 25,
                searching: false,
                autoWidth: false,
                order: [[1, 'asc']],
                language: {
                    lengthMenu: 'Tampilkan _MENU_',
                    info: '_START_–_END_ dari _TOTAL_ tamu',
                    infoEmpty: 'Belum ada tamu',
                    zeroRecords: 'Tidak ditemukan',
                    paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
                },
                columnDefs: [{ orderable: false, targets: [0, -1] }]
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

        document.querySelectorAll('[data-confirm-delete]').forEach(function (button) {
            button.addEventListener('click', function (event) {
                if (!confirm('Hapus tamu yang dipilih dari kategori ini?')) event.preventDefault();
            });
        });
    </script>
@endpush
