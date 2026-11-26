@extends('layouts.dashboard')

@section('title', 'Beranda')

@section('content')
@if (! $period)
    <div class="ws-card">
        @include('admin.partials.empty-state', [
            'icon' => 'ri-calendar-event-line',
            'title' => 'Belum ada event yudisium',
            'text' => 'Mulai dengan membuat event. Setelah itu Anda bisa mengisi data mahasiswa dan tamu undangan.',
            'ctaUrl' => route('admin.events.create'),
            'ctaLabel' => 'Buat Event Pertama',
        ])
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

    <div class="ws-hero mb-24">
        <div class="min-w-0">
            <div class="ws-hero__eyebrow">{{ $period->is_active ? 'Event aktif' : 'Event arsip' }}</div>
            <h1 class="ws-hero__title">{{ $period->name }}</h1>
            <div class="ws-hero__meta">
                <span><i class="ri-calendar-line"></i>{{ $period->event_date?->copy()->locale('id')->translatedFormat('l, d F Y') ?? 'Tanggal belum diatur' }}</span>
                @if ($period->event_time)
                    <span><i class="ri-time-line"></i>{{ $period->event_time }}</span>
                @endif
                <span><i class="ri-map-pin-line"></i>{{ $period->location ?: 'Lokasi belum diatur' }}</span>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.events.edit', $period) }}" class="btn btn-ghost d-inline-flex align-items-center gap-2">
                <i class="ri-edit-2-line"></i> Ubah info acara
            </a>
            <a href="{{ route('undangan.show', ['slug' => $period->slug]) }}" target="_blank" rel="noopener" class="btn btn-light d-inline-flex align-items-center gap-2">
                <i class="ri-external-link-line"></i> Lihat undangan
            </a>
        </div>
    </div>

    <div class="row gy-4 mb-24">
        <div class="col-sm-6 col-xl-3">
            <div class="ws-card ws-stat h-100">
                <div class="ws-stat__label"><i class="ri-graduation-cap-line"></i> Yudisiawan</div>
                <div class="ws-stat__value">{{ number_format($students['total']) }}</div>
                <div class="ws-stat__note">terdaftar di event ini</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="ws-card ws-stat h-100">
                <div class="ws-stat__label"><i class="ri-checkbox-circle-line"></i> Mahasiswa konfirmasi hadir</div>
                <div class="ws-stat__value">{{ number_format($students['attending']) }}</div>
                <div class="ws-progress"><span style="width: {{ $studentRsvpRate }}%"></span></div>
                <div class="ws-stat__note">{{ $studentRsvpRate }}% dari yudisiawan</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="ws-card ws-stat h-100">
                <div class="ws-stat__label"><i class="ri-team-line"></i> Tamu sudah menjawab</div>
                <div class="ws-stat__value">{{ number_format($guestAnswered) }}<span class="text-secondary-light fs-6 fw-semibold"> / {{ number_format($guests['total']) }}</span></div>
                <div class="ws-progress"><span style="width: {{ $guestRate }}%"></span></div>
                <div class="ws-stat__note">{{ number_format($guests['attending']) }} hadir · {{ number_format($guests['other']) }} berhalangan/diwakilkan</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="ws-card ws-stat h-100">
                <div class="ws-stat__label"><i class="ri-qr-scan-2-line"></i> Sudah check-in</div>
                <div class="ws-stat__value">{{ number_format($students['checked_in']) }}</div>
                <div class="ws-progress"><span style="width: {{ $checkinRate }}%"></span></div>
                <div class="ws-stat__note">{{ $checkinRate }}% dari yudisiawan</div>
            </div>
        </div>
    </div>

    <div class="row gy-4">
        <div class="col-xl-7">
            <div class="ws-card h-100">
                <div class="ws-card__head">
                    <div>
                        <h2 class="ws-card__title">Kesiapan event</h2>
                        <p class="ws-card__sub">
                            @if ($nextStep)
                                Langkah berikutnya: <strong class="text-primary-light">{{ $nextStep['title'] }}</strong>
                            @else
                                Semua persiapan sudah lengkap.
                            @endif
                        </p>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold text-primary-600" style="font-size:22px">{{ $doneCount }}/{{ $totalSteps }}</div>
                        <div class="ws-progress" style="width:120px"><span style="width: {{ $readyPercent }}%"></span></div>
                    </div>
                </div>
                <ol class="ws-checklist">
                    @foreach ($checklist as $item)
                        <li class="ws-check {{ $item['done'] ? 'is-done' : '' }}">
                            <span class="ws-check__mark">
                                @if ($item['done'])<i class="ri-check-line"></i>@else{{ $loop->iteration }}@endif
                            </span>
                            <div class="ws-check__body">
                                <div class="ws-check__title">{{ $item['title'] }}</div>
                                <div class="ws-check__text">{{ $item['text'] }}</div>
                            </div>
                            <a href="{{ $item['url'] }}" class="btn btn-sm {{ $item['done'] ? 'btn-outline-secondary' : 'btn-primary-600' }} flex-shrink-0">
                                {{ $item['done'] ? 'Buka' : $item['cta'] }}
                            </a>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="ws-card mb-24">
                <div class="ws-card__head">
                    <div>
                        <h2 class="ws-card__title">Link undangan mahasiswa</h2>
                        <p class="ws-card__sub">Satu link untuk semua yudisiawan. Mereka masuk dengan NIM.</p>
                    </div>
                </div>
                <div class="ws-card__body">
                    @if ($studentInvitationUrl)
                        <div class="d-flex gap-2">
                            <input id="dashStudentLink" class="form-control" value="{{ $studentInvitationUrl }}" readonly>
                            <button class="btn btn-primary-600 flex-shrink-0" type="button" data-copy="dashStudentLink">Salin</button>
                        </div>
                    @else
                        <p class="text-secondary-light mb-0">Belum ada kategori dengan verifikasi NIM. Atur di <a href="{{ route('admin.categories.index') }}" class="text-primary-600 fw-semibold">Kategori &amp; Teks Undangan</a>.</p>
                    @endif
                </div>
            </div>

            <div class="ws-card">
                <div class="ws-card__head">
                    <div>
                        <h2 class="ws-card__title">Pintasan</h2>
                        <p class="ws-card__sub">Pekerjaan yang paling sering dilakukan.</p>
                    </div>
                </div>
                <div class="ws-card__body d-grid gap-2">
                    <a href="{{ route('admin.participants.index', ['tab' => 'import']) }}" class="ws-quick">
                        <span class="ws-quick__icon"><i class="ri-file-excel-2-line"></i></span>
                        <span><span class="ws-quick__title d-block">Import data mahasiswa</span><span class="ws-quick__text">Upload Excel absensi atau template</span></span>
                    </a>
                    @if ($guestCategories->isNotEmpty())
                        <a href="{{ route('admin.recipients.index', ['categorySlug' => $guestCategories->first()->slug]) }}" class="ws-quick">
                            <span class="ws-quick__icon"><i class="ri-team-line"></i></span>
                            <span><span class="ws-quick__title d-block">Kelola tamu undangan</span><span class="ws-quick__text">{{ $guestCategories->count() }} kategori · tambah, import, salin link</span></span>
                        </a>
                    @endif
                    <a href="{{ route('admin.checkin.manual.index') }}" class="ws-quick">
                        <span class="ws-quick__icon"><i class="ri-user-follow-line"></i></span>
                        <span><span class="ws-quick__title d-block">Check-in hari H</span><span class="ws-quick__text">Cari NIM atau scan QR peserta</span></span>
                    </a>
                    <a href="{{ route('monitoring.mahasiswa') }}" class="ws-quick">
                        <span class="ws-quick__icon"><i class="ri-bar-chart-box-line"></i></span>
                        <span><span class="ws-quick__title d-block">Rekap kehadiran</span><span class="ws-quick__text">Pantau dan export konfirmasi</span></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
    @include('admin.partials.copy-script')
@endpush
