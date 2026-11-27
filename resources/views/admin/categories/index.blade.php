{{-- Daftar: edudash/student-list | Statistik: edudash/index --}}
@extends('layouts.dashboard')

@section('title', 'Kategori & Teks Undangan')
@section('breadcrumb_parent', 'Persiapan Acara')
@section('breadcrumb_active', 'Kategori & Teks Undangan')
@section('page_subtitle', 'Setiap kategori punya teks undangan dan cara buka sendiri. Klik nama kategori untuk mengubah teksnya.')

@section('page_actions')
    @if ($selectedPeriod)
        <a class="btn btn-primary-600 d-flex align-items-center gap-2" href="{{ route('admin.categories.create', ['period_id' => $selectedPeriod->id]) }}">
            <i class="ri-add-large-line text-md"></i>
            Tambah Kategori
        </a>
    @endif
@endsection

@section('content')
@include('layouts.partials.block-header')

@include('admin.partials.period-context', [
    'periods' => $periods,
    'selectedId' => $selectedPeriodId,
    'action' => route('admin.categories.index'),
    'previewUrl' => $selectedPeriod ? route('undangan.show', $selectedPeriod->slug) : null,
    'hint' => 'Urutan menentukan posisi di pilihan undangan.',
])

@if (! $selectedPeriod)
    <div class="card shadow-1 radius-8">
        <div class="card-body p-0">
            @include('admin.partials.empty-state', [
                'icon' => 'ri-calendar-event-line',
                'title' => 'Belum ada event',
                'text' => 'Buat event yudisium dulu, baru bisa menambah kategori undangan.',
                'ctaUrl' => route('admin.events.create'),
                'ctaLabel' => 'Buat Event',
            ])
        </div>
    </div>
@else
    <div class="row gy-4 mb-24">
        <div class="col-sm-6 col-xl-3">
            <div class="card shadow-1 radius-8 gradient-bg-end-1 h-100">
                <div class="card-body p-20">
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-16">
                        <div class="w-44-px h-44-px bg-warning-600 rounded-circle d-flex justify-content-center align-items-center text-white text-xl">
                            <i class="ri-price-tag-3-line"></i>
                        </div>
                        <p class="fw-medium text-primary-light mb-1">Total kategori</p>
                    </div>
                    <h6 class="mb-0">{{ number_format($categories->count()) }}</h6>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card shadow-1 radius-8 gradient-bg-end-2 h-100">
                <div class="card-body p-20">
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-16">
                        <div class="w-44-px h-44-px bg-success-600 rounded-circle d-flex justify-content-center align-items-center text-white text-xl">
                            <i class="ri-team-line"></i>
                        </div>
                        <p class="fw-medium text-primary-light mb-1">Punya daftar tamu</p>
                    </div>
                    <h6 class="mb-0">{{ number_format($categories->filter->usesRecipientDataAccess()->count()) }}</h6>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card shadow-1 radius-8 gradient-bg-end-3 h-100">
                <div class="card-body p-20">
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-16">
                        <div class="w-44-px h-44-px bg-info-600 rounded-circle d-flex justify-content-center align-items-center text-white text-xl">
                            <i class="ri-links-line"></i>
                        </div>
                        <p class="fw-medium text-primary-light mb-1">Satu link bersama</p>
                    </div>
                    <h6 class="mb-0">{{ number_format($categories->reject->usesPrivateAccess()->count()) }}</h6>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card shadow-1 radius-8 gradient-bg-end-4 h-100">
                <div class="card-body p-20">
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-16">
                        <div class="w-44-px h-44-px bg-primary-600 rounded-circle d-flex justify-content-center align-items-center text-white text-xl">
                            <i class="ri-checkbox-circle-line"></i>
                        </div>
                        <p class="fw-medium text-primary-light mb-1">Minta konfirmasi hadir</p>
                    </div>
                    <h6 class="mb-0">{{ number_format($categories->filter->requiresRsvp()->count()) }}</h6>
                </div>
            </div>
        </div>
    </div>

    <div class="card h-100 basic-data-table">
        <div class="card-body p-0 dataTable-wrapper">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-12 px-16 py-10 border-bottom border-neutral-200">
                <div>
                    <h6 class="fw-semibold mb-0">Daftar Kategori</h6>
                    <p class="text-sm text-secondary-light mb-0">{{ $selectedPeriod->name }} · {{ $categories->count() }} kategori</p>
                </div>
                <div class="d-flex align-items-center gap-12">
                    <div class="navbar-search dt-search m-0">
                        <input type="text" class="dt-input bg-transparent radius-4" placeholder="Cari kategori..." aria-label="Cari kategori">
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

            @if ($categories->isEmpty())
                @include('admin.partials.empty-state', [
                    'icon' => 'ri-price-tag-3-line',
                    'title' => 'Belum ada kategori',
                    'text' => 'Tambah kategori agar undangan publik/private punya jalur yang jelas.',
                    'ctaUrl' => route('admin.categories.create', ['period_id' => $selectedPeriod->id]),
                    'ctaLabel' => 'Tambah Kategori',
                ])
            @else
                <div class="p-0 table-responsive">
                    <table class="table bordered-table mb-0 data-table" id="categoriesTable">
                        <thead>
                            <tr>
                                <th scope="col">Urutan</th>
                                <th scope="col">Kategori</th>
                                <th scope="col">Akses</th>
                                <th scope="col">Konfirmasi</th>
                                <th scope="col">Data penerima</th>
                                <th scope="col" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($categories as $category)
                                @php
                                    $categoryInviteUrl = route('home', ['event' => $selectedPeriod->slug, 'to' => $category->slug]);
                                    $categoryShareUrl = $category->usesPrivateAccess()
                                        ? $categoryInviteUrl.'&ref=TOKEN_UNIK'
                                        : $categoryInviteUrl;
                                    $categoryLinkId = 'category-link-'.$category->id;
                                    $accessInfo = match ($category->access_mode) {
                                        \App\Models\InvitationCategory::ACCESS_NIM => ['Masuk dengan NIM', 'Satu link, mahasiswa mengetik NIM'],
                                        \App\Models\InvitationCategory::ACCESS_NIP => ['Masuk dengan NIP', 'Satu link, tamu mengetik NIP'],
                                        \App\Models\InvitationCategory::ACCESS_NAME => ['Masuk dengan nama', 'Satu link, tamu mencari namanya'],
                                        \App\Models\InvitationCategory::ACCESS_PUBLIC => ['Terbuka untuk umum', 'Siapa pun dengan link bisa membuka'],
                                        default => ['Link pribadi per tamu', 'Setiap tamu mendapat link sendiri'],
                                    };
                                    $hasGuestList = $category->usesRecipientDataAccess();
                                @endphp
                                <tr>
                                    <td>
                                        <span class="fw-semibold text-primary-light">{{ $category->sort_order ?: $loop->iteration }}</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="text-md fw-medium text-primary-light hover-text-primary d-block">{{ $category->title }}</a>
                                        <div class="text-sm text-secondary-light">Sapaan: {{ $category->recipient_label }}</div>
                                    </td>
                                    <td>
                                        <span class="bg-{{ $category->usesPrivateAccess() ? 'warning' : 'info' }}-100 text-{{ $category->usesPrivateAccess() ? 'warning' : 'info' }}-600 px-12 py-4 radius-4 fw-medium text-sm">
                                            {{ $accessInfo[0] }}
                                        </span>
                                        <div class="text-sm text-secondary-light mt-4">{{ $accessInfo[1] }}</div>
                                    </td>
                                    <td>
                                        <span class="bg-{{ $category->requiresRsvp() ? 'success' : 'neutral' }}-100 text-{{ $category->requiresRsvp() ? 'success' : 'secondary' }}-600 px-12 py-4 radius-4 fw-medium text-sm">
                                            {{ $category->requiresRsvp() ? 'Diminta' : 'Tidak diminta' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span id="{{ $categoryLinkId }}" class="d-none">{{ $categoryShareUrl }}</span>
                                        @if ($hasGuestList)
                                            <a href="{{ route('admin.recipients.index', ['categorySlug' => $category->slug, 'period_id' => $selectedPeriod->id]) }}" class="btn btn-sm btn-outline-primary-600 d-inline-flex align-items-center gap-1 text-nowrap">
                                                <i class="ri-team-line"></i> Daftar tamu
                                            </a>
                                        @elseif ($category->usesNimAccess())
                                            <a href="{{ route('admin.participants.index') }}" class="btn btn-sm btn-outline-primary-600 d-inline-flex align-items-center gap-1 text-nowrap">
                                                <i class="ri-graduation-cap-line"></i> Data mahasiswa
                                            </a>
                                        @else
                                            <span class="text-sm text-secondary-light">Tanpa daftar tamu</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="dropdown d-inline-block">
                                            <button type="button" class="text-primary-light text-xl" data-bs-toggle="dropdown" aria-label="Aksi kategori">
                                                <iconify-icon icon="tabler:dots-vertical"></iconify-icon>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end border p-12">
                                                @unless ($category->usesPrivateAccess())
                                                    <li>
                                                        <a class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 py-6 d-flex align-items-center gap-2" href="{{ $categoryInviteUrl }}" target="_blank" rel="noopener">
                                                            <i class="ri-eye-line"></i> Preview
                                                        </a>
                                                    </li>
                                                @endunless
                                                <li>
                                                    <button class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 py-6 d-flex align-items-center gap-2" type="button" data-copy="{{ $categoryLinkId }}">
                                                        <i class="ri-file-copy-line"></i> Salin link
                                                    </button>
                                                </li>
                                                @if ($category->usesPrivateAccess())
                                                    <li>
                                                        <a class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 py-6 d-flex align-items-center gap-2" href="{{ route('admin.recipients.index', ['categorySlug' => $category->slug, 'period_id' => $selectedPeriod->id]) }}">
                                                            <i class="ri-group-line"></i> Kelola penerima
                                                        </a>
                                                    </li>
                                                @endif
                                                <li>
                                                    <a class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 py-6 d-flex align-items-center gap-2" href="{{ route('admin.categories.edit', $category) }}">
                                                        <i class="ri-edit-2-line"></i> Ubah teks &amp; pengaturan
                                                    </a>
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
@endif
@endsection

@push('scripts')
    @include('admin.partials.copy-script')
    <script>
        $(function () {
            var table = $('#categoriesTable');
            if (!table.length) return;
            var dt = new DataTable('#categoriesTable', {
                pageLength: 10,
                lengthChange: true,
                searching: true,
                info: true,
                paging: true,
                order: [[0, 'asc']],
                layout: {
                    topStart: null,
                    topEnd: null,
                    bottomStart: 'info',
                    bottomEnd: 'paging'
                },
                language: {
                    lengthMenu: 'Tampilkan _MENU_',
                    info: '_START_–_END_ dari _TOTAL_ kategori',
                    infoEmpty: 'Belum ada kategori',
                    zeroRecords: 'Tidak ditemukan',
                    paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
                },
                columnDefs: [{ orderable: false, targets: [4, 5] }]
            });
            var $wrap = table.closest('.dataTable-wrapper');
            $wrap.find('.dt-search .dt-input').on('keyup', function () {
                dt.search(this.value).draw();
            });
            $wrap.find('.dt-length .dt-input').on('change', function () {
                dt.page.len(Number(this.value) || 10).draw();
            });
        });
    </script>
@endpush
