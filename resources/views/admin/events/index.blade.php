@extends('layouts.dashboard')

@section('title', 'Semua Event')
@section('breadcrumb_parent', 'Pengaturan')
@section('breadcrumb_active', 'Semua Event')
@section('page_subtitle', 'Daftar seluruh periode yudisium. Tekan tombol Kelola untuk berpindah ke event lain.')

@section('page_actions')
    <a class="btn btn-primary-600 d-flex align-items-center gap-2" href="{{ route('admin.events.create') }}">
        <i class="ri-add-large-line text-md"></i>
        Buat Event Baru
    </a>
@endsection

@section('content')
@include('layouts.partials.block-header')

@php
    $activeCount = $periods->where('is_active', true)->count();
    $publishedCount = $periods->where('is_published', true)->count();
@endphp

<div class="row gy-4 mb-24">
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-1 radius-8 gradient-bg-end-1 h-100">
            <div class="card-body p-20">
                <div class="d-flex align-items-center gap-3 mb-12">
                    <div class="w-44-px h-44-px bg-warning-600 rounded-circle d-flex justify-content-center align-items-center">
                        <img src="{{ asset('edudash/images/icons/dashboard-icon1.png') }}" alt="">
                    </div>
                    <p class="fw-medium text-primary-light mb-0">Total Event</p>
                </div>
                <h6 class="mb-0">{{ number_format($periods->count()) }}</h6>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-1 radius-8 gradient-bg-end-5 h-100">
            <div class="card-body p-20">
                <div class="d-flex align-items-center gap-3 mb-12">
                    <div class="w-44-px h-44-px bg-success-600 rounded-circle d-flex justify-content-center align-items-center">
                        <img src="{{ asset('edudash/images/icons/dashboard-icon5.png') }}" alt="">
                    </div>
                    <p class="fw-medium text-primary-light mb-0">Aktif</p>
                </div>
                <h6 class="mb-0">{{ number_format($activeCount) }}</h6>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-1 radius-8 gradient-bg-end-2 h-100">
            <div class="card-body p-20">
                <div class="d-flex align-items-center gap-3 mb-12">
                    <div class="w-44-px h-44-px bg-blue-600 rounded-circle d-flex justify-content-center align-items-center">
                        <img src="{{ asset('edudash/images/icons/dashboard-icon2.png') }}" alt="">
                    </div>
                    <p class="fw-medium text-primary-light mb-0">Publik</p>
                </div>
                <h6 class="mb-0">{{ number_format($publishedCount) }}</h6>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-1 radius-8 gradient-bg-end-4 h-100">
            <div class="card-body p-20">
                <div class="d-flex align-items-center gap-3 mb-12">
                    <div class="w-44-px h-44-px bg-primary-600 rounded-circle d-flex justify-content-center align-items-center">
                        <img src="{{ asset('edudash/images/icons/dashboard-icon4.png') }}" alt="">
                    </div>
                    <p class="fw-medium text-primary-light mb-0">Arsip</p>
                </div>
                <h6 class="mb-0">{{ number_format(max(0, $periods->count() - $activeCount)) }}</h6>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-1 radius-8 admin-table-card">
    <div class="card-body p-0">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-16 px-20 py-16 border-bottom border-neutral-200">
            <div>
                <h6 class="fw-semibold mb-0">Daftar Event</h6>
                <p class="admin-muted mb-0 mt-4">Event yang sedang dikelola ditandai. Hanya satu event yang aktif untuk tamu.</p>
            </div>
        </div>

        @if ($periods->isEmpty())
            @include('admin.partials.empty-state', [
                'icon' => 'ri-calendar-event-line',
                'title' => 'Belum ada event',
                'text' => 'Buat event pertama untuk mulai mengelola mahasiswa dan undangan.',
                'ctaUrl' => route('admin.events.create'),
                'ctaLabel' => 'Tambah Event',
            ])
        @else
            <div class="table-responsive">
                <table class="table bordered-table mb-0 ws-wrap-table" id="eventsTable">
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Jadwal & Lokasi</th>
                            <th>Status</th>
                            <th>Statistik</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($periods as $period)
                            @php
                                $invitationLinkId = 'invitation-link-'.$period->id;
                                $checkinLinkId = 'checkin-link-'.$period->id;
                                $invitationUrl = route('undangan.show', ['slug' => $period->slug, 'to' => 'yudisiawan', 'preview' => 'open']);
                                $checkinUrl = route('checkin.form', ['slug' => $period->slug]);
                                $attendingCount = $period->participant_attending_count + $period->recipient_attending_count;
                            @endphp
                            @php $isCurrent = ($currentPeriod?->id ?? null) === $period->id; @endphp
                            <tr class="{{ $isCurrent ? 'is-current-event' : '' }}">
                                <td>
                                    <div class="admin-title">{{ $period->archive_title }}</div>
                                    @if ($isCurrent)
                                        <span class="admin-chip admin-chip--info mt-4"><i class="ri-focus-3-line"></i> Sedang dikelola</span>
                                    @endif
                                    <span id="{{ $invitationLinkId }}" class="d-none">{{ $invitationUrl }}</span>
                                    <span id="{{ $checkinLinkId }}" class="d-none">{{ $checkinUrl }}</span>
                                </td>
                                <td>
                                    <div class="fw-medium text-primary-light">{{ $period->event_date?->copy()->locale('id')->translatedFormat('d F Y') ?: 'Tanggal belum diatur' }}</div>
                                    <div class="admin-muted">{{ $period->location ?: 'Lokasi belum diatur' }}</div>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-2">
                                        <span class="admin-chip {{ $period->is_active ? 'admin-chip--ok' : 'admin-chip--warn' }}">
                                            {{ $period->is_active ? 'Aktif' : 'Arsip' }}
                                        </span>
                                        <span class="admin-chip {{ $period->is_published ? 'admin-chip--info' : 'admin-chip--mute' }}">
                                            {{ $period->is_published ? 'Publik' : 'Private' }}
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-2">
                                        <div class="admin-metric"><span>Yudisiawan</span><strong>{{ number_format($period->participants_count) }}</strong></div>
                                        <div class="admin-metric"><span>Tamu</span><strong>{{ number_format($period->recipients_count) }}</strong></div>
                                        <div class="admin-metric"><span>Hadir</span><strong>{{ number_format($attendingCount) }}</strong></div>
                                    </div>
                                </td>
                                <td class="text-end text-nowrap">
                                    @unless ($isCurrent)
                                        <form method="post" action="{{ route('admin.event-context') }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="period_id" value="{{ $period->id }}">
                                            <input type="hidden" name="redirect" value="{{ route('admin.dashboard') }}">
                                            <button type="submit" class="btn btn-sm btn-primary-600">Kelola</button>
                                        </form>
                                    @endunless
                                    <div class="dropdown admin-action-menu d-inline-block">
                                        <button type="button" class="dropdown-toggle" data-bs-toggle="dropdown" aria-label="Aksi event">
                                            <iconify-icon icon="tabler:dots-vertical" class="text-xl"></iconify-icon>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end border p-12">
                                            <li>
                                                <a class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 py-6 d-flex align-items-center gap-2" href="{{ $invitationUrl }}" target="_blank" rel="noopener">
                                                    <i class="ri-eye-line"></i> Preview undangan
                                                </a>
                                            </li>
                                            <li>
                                                <button class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 py-6 d-flex align-items-center gap-2" type="button" data-copy="{{ $invitationLinkId }}">
                                                    <i class="ri-file-copy-line"></i> Salin link undangan
                                                </button>
                                            </li>
                                            <li>
                                                <button class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 py-6 d-flex align-items-center gap-2" type="button" data-copy="{{ $checkinLinkId }}">
                                                    <i class="ri-qr-scan-2-line"></i> Salin link check-in
                                                </button>
                                            </li>
                                            <li>
                                                <a class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 py-6 d-flex align-items-center gap-2" href="{{ route('admin.participants.index', ['period_id' => $period->id]) }}">
                                                    <i class="ri-graduation-cap-line"></i> Mahasiswa
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 py-6 d-flex align-items-center gap-2" href="{{ route('admin.categories.index', ['period_id' => $period->id]) }}">
                                                    <i class="ri-price-tag-3-line"></i> Kategori
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 py-6 d-flex align-items-center gap-2" href="{{ route('admin.events.edit', $period) }}">
                                                    <i class="ri-edit-2-line"></i> Ubah info &amp; jadwal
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
@endsection

@push('head')
<style>
    #eventsTable tr.is-current-event > td { background: var(--primary-50); }
    [data-theme=dark] #eventsTable tr.is-current-event > td { background: rgba(37,161,148,.12); }
</style>
@endpush

@push('scripts')
    @include('admin.partials.copy-script')
    <script>
        $(function () {
            if (!$('#eventsTable').length) return;
            $('#eventsTable').DataTable({
                pageLength: 10,
                autoWidth: false,
                order: [],
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_',
                    info: '_START_–_END_ dari _TOTAL_ event',
                    infoEmpty: 'Belum ada event',
                    zeroRecords: 'Tidak ditemukan',
                    paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
                },
                columnDefs: [{ orderable: false, targets: [3, 4] }]
            });
        });
    </script>
@endpush
