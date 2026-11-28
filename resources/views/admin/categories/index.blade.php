{{-- Daftar: edudash/student-list | Statistik: edudash/index --}}
@extends('layouts.dashboard')

@section('title', 'Kategori & Teks Undangan')
@section('breadcrumb_parent', 'Persiapan Acara')
@section('breadcrumb_active', 'Kategori & Teks Undangan')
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
    <div class="card h-100 basic-data-table">
        <div class="card-body p-0 dataTable-wrapper">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-8 px-16 py-8 border-bottom border-neutral-200">
                <div class="d-flex flex-wrap align-items-center gap-8">
                    <span class="bg-neutral-100 text-primary-light px-10 py-4 radius-8 text-sm"><strong>{{ number_format($categories->count()) }}</strong> kategori</span>
                    <span class="bg-success-50 text-success-600 px-10 py-4 radius-8 text-sm"><strong>{{ number_format($categories->filter->usesRecipientDataAccess()->count()) }}</strong> daftar tamu</span>
                    <span class="bg-info-50 text-info-600 px-10 py-4 radius-8 text-sm"><strong>{{ number_format($categories->reject->usesPrivateAccess()->count()) }}</strong> link bersama</span>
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
