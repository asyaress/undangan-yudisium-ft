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
            <div class="card shadow-1 radius-8 h-100">
                <div class="card-body p-20">
                    <p class="text-sm text-secondary-light mb-8">Total kategori</p>
                    <h5 class="mb-0">{{ number_format($categories->count()) }}</h5>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card shadow-1 radius-8 h-100">
                <div class="card-body p-20">
                    <p class="text-sm text-secondary-light mb-8">Punya daftar tamu</p>
                    <h5 class="mb-0">{{ number_format($categories->filter->usesRecipientDataAccess()->count()) }}</h5>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card shadow-1 radius-8 h-100">
                <div class="card-body p-20">
                    <p class="text-sm text-secondary-light mb-8">Satu link bersama</p>
                    <h5 class="mb-0">{{ number_format($categories->reject->usesPrivateAccess()->count()) }}</h5>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card shadow-1 radius-8 h-100">
                <div class="card-body p-20">
                    <p class="text-sm text-secondary-light mb-8">Minta konfirmasi hadir</p>
                    <h5 class="mb-0">{{ number_format($categories->filter->requiresRsvp()->count()) }}</h5>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-1 radius-8 admin-table-card">
        <div class="card-body p-0">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-16 px-20 py-16 border-bottom border-neutral-200">
                <div>
                    <h6 class="fw-semibold mb-0">Daftar Kategori</h6>
                    <p class="admin-muted mb-0 mt-4">{{ $selectedPeriod->name }}</p>
                </div>
                <span class="admin-chip admin-chip--info">{{ $categories->count() }} kategori</span>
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
                <div class="table-responsive">
                    <table class="table bordered-table mb-0" id="categoriesTable">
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
                                @endphp
                                <tr>
                                    <td>
                                        <span class="fw-semibold text-primary-light">{{ $category->sort_order ?: $loop->iteration }}</span>
                                    </td>
                                    @php
                                        $accessInfo = match ($category->access_mode) {
                                            \App\Models\InvitationCategory::ACCESS_NIM => ['Masuk dengan NIM', 'Satu link, mahasiswa mengetik NIM'],
                                            \App\Models\InvitationCategory::ACCESS_NIP => ['Masuk dengan NIP', 'Satu link, tamu mengetik NIP'],
                                            \App\Models\InvitationCategory::ACCESS_NAME => ['Masuk dengan nama', 'Satu link, tamu mencari namanya'],
                                            \App\Models\InvitationCategory::ACCESS_PUBLIC => ['Terbuka untuk umum', 'Siapa pun dengan link bisa membuka'],
                                            default => ['Link pribadi per tamu', 'Setiap tamu mendapat link sendiri'],
                                        };
                                        $hasGuestList = $category->usesRecipientDataAccess();
                                    @endphp
                                    <td>
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="admin-title d-block hover-text-primary">{{ $category->title }}</a>
                                        <div class="admin-muted">Sapaan: {{ $category->recipient_label }}</div>
                                    </td>
                                    <td>
                                        <span class="admin-chip {{ $category->usesPrivateAccess() ? 'admin-chip--warn' : 'admin-chip--info' }}">
                                            {{ $accessInfo[0] }}
                                        </span>
                                        <div class="admin-muted mt-4">{{ $accessInfo[1] }}</div>
                                    </td>
                                    <td>
                                        <span class="admin-chip {{ $category->requiresRsvp() ? 'admin-chip--ok' : 'admin-chip--mute' }}">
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
                                            <span class="admin-muted">Tanpa daftar tamu</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="dropdown admin-action-menu d-inline-block">
                                            <button type="button" class="dropdown-toggle" data-bs-toggle="dropdown" aria-label="Aksi kategori">
                                                <iconify-icon icon="tabler:dots-vertical" class="text-xl"></iconify-icon>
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
            table.DataTable({
                pageLength: 10,
                order: [[0, 'asc']],
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_',
                    info: '_START_–_END_ dari _TOTAL_ kategori',
                    infoEmpty: 'Belum ada kategori',
                    zeroRecords: 'Tidak ditemukan',
                    paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
                },
                columnDefs: [{ orderable: false, targets: [4, 5] }]
            });
        });
    </script>
@endpush
