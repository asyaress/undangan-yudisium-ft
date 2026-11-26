{{-- Contoh kartu statistik/konten: edudash/resources/views/index.blade.php --}}
@extends('layouts.dashboard')

@section('title', 'Beranda')
@section('page_subtitle', 'Pantau kesiapan acara, undangan, dan check-in untuk event yang sedang dikelola.')

@section('content')
@include('layouts.partials.block-header')

@if (! $period)
    <div class="card shadow-1 radius-8">
        <div class="card-body p-40 text-center">
            <div class="w-64-px h-64-px bg-primary-50 text-primary-600 rounded-circle d-flex justify-content-center align-items-center mx-auto mb-16 text-2xl">
                <i class="ri-calendar-event-line"></i>
            </div>
            <h6 class="fw-semibold mb-8">Belum ada event yudisium</h6>
            <p class="text-secondary-light mb-24 mx-auto" style="max-width:42ch">Mulai dengan membuat event. Setelah itu Anda bisa mengisi data mahasiswa dan tamu undangan.</p>
            <a href="{{ route('admin.events.create') }}" class="btn btn-primary-600 d-inline-flex align-items-center gap-2">
                <i class="ri-add-large-line"></i> Buat Event Pertama
            </a>
        </div>
    </div>
@else
    @php
        $doneCount = collect($checklist)->where('done', true)->count();
        $totalSteps = count($checklist);
        $readyPercent = $totalSteps ? round($doneCount / $totalSteps * 100) : 0;
        $nextStep = collect($checklist)->firstWhere('done', false);

        $studentRsvpRate = $students['total'] > 0 ? round($students['attending'] / $students['total'] * 100) : 0;
        $checkinRate = $students['total'] > 0 ? round($students['checked_in'] / $students['total'] * 100) : 0;
        $guestAnswered = $guests['attending'] + $guests['other'];
        $guestRate = $guests['total'] > 0 ? round($guestAnswered / $guests['total'] * 100) : 0;
    @endphp

    <div class="card shadow-1 radius-8 overflow-hidden mb-24">
        <div class="card-body p-24 bg-primary-600">
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
                <div class="min-w-0 text-white">
                    <span class="bg-white bg-opacity-20 text-white text-xs fw-semibold px-10 py-4 radius-4 d-inline-flex mb-12">
                        {{ $period->is_active ? 'Event aktif' : 'Event arsip' }}
                    </span>
                    <h6 class="text-white fw-semibold mb-12">{{ $period->name }}</h6>
                    <div class="d-flex flex-wrap align-items-center gap-3 text-sm text-white text-opacity-90">
                        <span class="d-inline-flex align-items-center gap-2">
                            <i class="ri-calendar-line"></i>
                            {{ $period->event_date?->copy()->locale('id')->translatedFormat('l, d F Y') ?? 'Tanggal belum diatur' }}
                        </span>
                        @if ($period->event_time)
                            <span class="d-inline-flex align-items-center gap-2">
                                <i class="ri-time-line"></i>{{ $period->event_time }}
                            </span>
                        @endif
                        <span class="d-inline-flex align-items-center gap-2">
                            <i class="ri-map-pin-line"></i>{{ $period->location ?: 'Lokasi belum diatur' }}
                        </span>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.events.edit', $period) }}" class="btn btn-neutral-900 d-inline-flex align-items-center gap-2">
                        <i class="ri-edit-2-line"></i> Ubah info acara
                    </a>
                    <a href="{{ route('undangan.show', ['slug' => $period->slug]) }}" target="_blank" rel="noopener" class="btn bg-white text-primary-600 d-inline-flex align-items-center gap-2">
                        <i class="ri-external-link-line"></i> Lihat undangan
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row gy-4 mb-24">
        <div class="col-sm-6 col-xl-3">
            <div class="card shadow-1 radius-8 gradient-bg-end-1 h-100">
                <div class="card-body p-20">
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-16">
                        <div class="w-44-px h-44-px bg-warning-600 rounded-circle d-flex justify-content-center align-items-center">
                            <img src="{{ asset('edudash/images/icons/dashboard-icon1.png') }}" alt="Icon">
                        </div>
                        <p class="fw-medium text-primary-light mb-1">Yudisiawan</p>
                    </div>
                    <h6 class="mb-0">{{ number_format($students['total']) }}</h6>
                    <p class="fw-medium text-sm text-primary-light mt-12 mb-0">terdaftar di event ini</p>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card shadow-1 radius-8 gradient-bg-end-5 h-100">
                <div class="card-body p-20">
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-16">
                        <div class="w-44-px h-44-px bg-success-600 rounded-circle d-flex justify-content-center align-items-center">
                            <img src="{{ asset('edudash/images/icons/dashboard-icon5.png') }}" alt="Icon">
                        </div>
                        <p class="fw-medium text-primary-light mb-1">Mahasiswa konfirmasi hadir</p>
                    </div>
                    <h6 class="mb-0">{{ number_format($students['attending']) }}</h6>
                    <div class="progress h-8-px bg-neutral-200 mt-12 radius-4">
                        <div class="progress-bar bg-success-600" style="width: {{ $studentRsvpRate }}%"></div>
                    </div>
                    <p class="fw-medium text-sm text-primary-light mt-8 mb-0">{{ $studentRsvpRate }}% dari yudisiawan</p>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card shadow-1 radius-8 gradient-bg-end-2 h-100">
                <div class="card-body p-20">
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-16">
                        <div class="w-44-px h-44-px bg-blue-600 rounded-circle d-flex justify-content-center align-items-center">
                            <img src="{{ asset('edudash/images/icons/dashboard-icon2.png') }}" alt="Icon">
                        </div>
                        <p class="fw-medium text-primary-light mb-1">Tamu sudah menjawab</p>
                    </div>
                    <h6 class="mb-0">
                        {{ number_format($guestAnswered) }}
                        <span class="text-secondary-light text-md fw-semibold">/ {{ number_format($guests['total']) }}</span>
                    </h6>
                    <div class="progress h-8-px bg-neutral-200 mt-12 radius-4">
                        <div class="progress-bar bg-blue-600" style="width: {{ $guestRate }}%"></div>
                    </div>
                    <p class="fw-medium text-sm text-primary-light mt-8 mb-0">
                        {{ number_format($guests['attending']) }} hadir · {{ number_format($guests['other']) }} berhalangan/diwakilkan
                    </p>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card shadow-1 radius-8 gradient-bg-end-4 h-100">
                <div class="card-body p-20">
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-16">
                        <div class="w-44-px h-44-px bg-primary-600 rounded-circle d-flex justify-content-center align-items-center">
                            <img src="{{ asset('edudash/images/icons/dashboard-icon4.png') }}" alt="Icon">
                        </div>
                        <p class="fw-medium text-primary-light mb-1">Sudah check-in</p>
                    </div>
                    <h6 class="mb-0">{{ number_format($students['checked_in']) }}</h6>
                    <div class="progress h-8-px bg-neutral-200 mt-12 radius-4">
                        <div class="progress-bar bg-primary-600" style="width: {{ $checkinRate }}%"></div>
                    </div>
                    <p class="fw-medium text-sm text-primary-light mt-8 mb-0">{{ $checkinRate }}% dari yudisiawan</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row gy-4">
        <div class="col-xl-7">
            <div class="card shadow-1 radius-8 h-100">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 px-20 py-16 border-bottom border-neutral-200">
                        <div>
                            <h6 class="text-lg mb-4">Kesiapan event</h6>
                            <p class="text-sm text-secondary-light mb-0">
                                @if ($nextStep)
                                    Langkah berikutnya: <span class="fw-semibold text-primary-light">{{ $nextStep['title'] }}</span>
                                @else
                                    Semua persiapan sudah lengkap.
                                @endif
                            </p>
                        </div>
                        <div class="text-end">
                            <h6 class="text-primary-600 mb-4">{{ $doneCount }}/{{ $totalSteps }}</h6>
                            <div class="progress h-8-px bg-neutral-200 radius-4" style="width:120px">
                                <div class="progress-bar bg-primary-600" style="width: {{ $readyPercent }}%"></div>
                            </div>
                        </div>
                    </div>
                    <div class="p-20 d-flex flex-column gap-16">
                        @foreach ($checklist as $item)
                            <div class="d-flex align-items-center justify-content-between gap-3 {{ ! $loop->last ? 'pb-16 border-bottom border-neutral-200' : '' }}">
                                <div class="d-flex align-items-start gap-12 min-w-0">
                                    <span class="w-36-px h-36-px rounded-circle d-flex justify-content-center align-items-center flex-shrink-0 {{ $item['done'] ? 'bg-success-100 text-success-600' : 'bg-neutral-100 text-secondary-light' }}">
                                        @if ($item['done'])
                                            <i class="ri-check-line"></i>
                                        @else
                                            <span class="fw-semibold text-sm">{{ $loop->iteration }}</span>
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <h6 class="text-md mb-4">{{ $item['title'] }}</h6>
                                        <p class="text-sm text-secondary-light mb-0">{{ $item['text'] }}</p>
                                    </div>
                                </div>
                                <a href="{{ $item['url'] }}" class="btn btn-sm {{ $item['done'] ? 'btn-outline-secondary' : 'btn-primary-600' }} flex-shrink-0">
                                    {{ $item['done'] ? 'Buka' : $item['cta'] }}
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card shadow-1 radius-8 mb-24">
                <div class="card-body p-0">
                    <div class="px-20 py-16 border-bottom border-neutral-200">
                        <h6 class="text-lg mb-4">Link undangan mahasiswa</h6>
                        <p class="text-sm text-secondary-light mb-0">Satu link untuk semua yudisiawan. Mereka masuk dengan NIM.</p>
                    </div>
                    <div class="p-20">
                        @if ($studentInvitationUrl)
                            <div class="d-flex gap-2">
                                <input id="dashStudentLink" class="form-control radius-8" value="{{ $studentInvitationUrl }}" readonly>
                                <button class="btn btn-primary-600 flex-shrink-0" type="button" data-copy="dashStudentLink">Salin</button>
                            </div>
                        @else
                            <p class="text-secondary-light mb-0">
                                Belum ada kategori dengan verifikasi NIM. Atur di
                                <a href="{{ route('admin.categories.index') }}" class="text-primary-600 fw-semibold">Kategori &amp; Teks Undangan</a>.
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card shadow-1 radius-8">
                <div class="card-body p-0">
                    <div class="px-20 py-16 border-bottom border-neutral-200">
                        <h6 class="text-lg mb-4">Pintasan</h6>
                        <p class="text-sm text-secondary-light mb-0">Pekerjaan yang paling sering dilakukan.</p>
                    </div>
                    <div class="p-20 d-grid gap-12">
                        <a href="{{ route('admin.participants.index', ['tab' => 'import']) }}"
                            class="d-flex align-items-center gap-12 px-12 py-12 radius-8 border border-neutral-200 bg-hover-neutral-50 text-decoration-none">
                            <span class="w-40-px h-40-px bg-success-100 text-success-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                                <i class="ri-file-excel-2-line"></i>
                            </span>
                            <span>
                                <span class="fw-semibold text-primary-light d-block">Import data mahasiswa</span>
                                <span class="text-sm text-secondary-light">Upload Excel absensi atau template</span>
                            </span>
                        </a>
                        @if ($guestCategories->isNotEmpty())
                            <a href="{{ route('admin.recipients.index', ['categorySlug' => $guestCategories->first()->slug]) }}"
                                class="d-flex align-items-center gap-12 px-12 py-12 radius-8 border border-neutral-200 bg-hover-neutral-50 text-decoration-none">
                                <span class="w-40-px h-40-px bg-blue-100 text-blue-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                                    <i class="ri-team-line"></i>
                                </span>
                                <span>
                                    <span class="fw-semibold text-primary-light d-block">Kelola tamu undangan</span>
                                    <span class="text-sm text-secondary-light">{{ $guestCategories->count() }} kategori · tambah, import, salin link</span>
                                </span>
                            </a>
                        @endif
                        <a href="{{ route('admin.checkin.manual.index') }}"
                            class="d-flex align-items-center gap-12 px-12 py-12 radius-8 border border-neutral-200 bg-hover-neutral-50 text-decoration-none">
                            <span class="w-40-px h-40-px bg-primary-50 text-primary-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                                <i class="ri-user-follow-line"></i>
                            </span>
                            <span>
                                <span class="fw-semibold text-primary-light d-block">Check-in hari H</span>
                                <span class="text-sm text-secondary-light">Cari NIM atau scan QR peserta</span>
                            </span>
                        </a>
                        <a href="{{ route('monitoring.mahasiswa') }}"
                            class="d-flex align-items-center gap-12 px-12 py-12 radius-8 border border-neutral-200 bg-hover-neutral-50 text-decoration-none">
                            <span class="w-40-px h-40-px bg-warning-100 text-warning-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                                <i class="ri-bar-chart-box-line"></i>
                            </span>
                            <span>
                                <span class="fw-semibold text-primary-light d-block">Rekap kehadiran</span>
                                <span class="text-sm text-secondary-light">Pantau dan export konfirmasi</span>
                            </span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
    @include('admin.partials.copy-script')
@endpush
