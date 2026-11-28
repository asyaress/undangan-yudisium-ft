{{-- Contoh struktur: edudash/resources/views/layouts/partials/sidebar.blade.php --}}
@php
    $sbPeriod = $currentPeriod ?? null;
    $sbGuestCategories = $currentGuestCategories ?? collect();
    $sbStats = $sidebarStats ?? ['participants' => 0, 'recipients' => 0, 'rsvp' => 0];
    $sbCategorySlug = request()->routeIs('admin.recipients.*') ? request()->route('categorySlug') : null;
    $sbIsGuests = request()->routeIs('admin.recipients.*');
    $sbIsEventEdit = $sbPeriod && request()->routeIs('admin.events.edit') && (int) optional(request()->route('period'))->id === (int) $sbPeriod->id;

    $sbItem = function (bool $active) {
        return $active ? 'active-page' : '';
    };
@endphp
<aside class="sidebar">
  <button type="button" class="sidebar-close-btn">
    <iconify-icon icon="radix-icons:cross-2"></iconify-icon>
  </button>
  <div class="">
    <div class="sidebar-logo d-flex align-items-center justify-content-between">
      <a href="{{ route('admin.dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none">
        <img src="{{ asset('Unmul.png') }}" alt="Logo Universitas Mulawarman" class="light-logo">
        <img src="{{ asset('Unmul.png') }}" alt="Logo Universitas Mulawarman" class="dark-logo">
        <img src="{{ asset('Unmul.png') }}" alt="Logo Universitas Mulawarman" class="logo-icon">
        <span class="text-md fw-semibold text-primary-light d-none d-xl-inline">Yudisium FT</span>
      </a>
      <button type="button" class="text-xxl d-xl-flex d-none line-height-1 sidebar-toggle text-neutral-500"
        aria-label="Collapse Sidebar">
        <i class="ri-contract-left-line"></i>
      </button>
    </div>
  </div>

  <div class="sidebar-menu-area">
    <ul class="sidebar-menu" id="sidebar-menu">
      <li>
        <a href="{{ route('admin.dashboard') }}" class="{{ $sbItem(request()->routeIs('admin.dashboard')) }}">
          <i class="ri-home-4-line"></i>
          <span>Beranda</span>
        </a>
      </li>

      <li class="sidebar-menu-group-title">1 · Persiapan Acara</li>
      @if ($sbPeriod)
        <li>
          <a href="{{ route('admin.events.edit', $sbPeriod->id) }}" class="{{ $sbItem($sbIsEventEdit) }}">
            <i class="ri-calendar-event-line"></i>
            <span>Info &amp; Jadwal Acara</span>
          </a>
        </li>
      @endif
      <li>
        <a href="{{ route('admin.categories.index') }}" class="{{ $sbItem(request()->routeIs('admin.categories.*')) }}">
          <i class="ri-file-text-line"></i>
          <span>Kategori &amp; Teks Undangan</span>
        </a>
      </li>

      <li class="sidebar-menu-group-title">2 · Data Undangan</li>
      <li>
        <a href="{{ route('admin.participants.index') }}" class="{{ $sbItem(request()->routeIs('admin.participants.*')) }}">
          <i class="ri-graduation-cap-line"></i>
          <span>Mahasiswa</span>
          <span class="text-xs text-secondary-light ms-auto">{{ number_format($sbStats['participants']) }}</span>
        </a>
      </li>
      @if ($sbGuestCategories->isNotEmpty())
        <li class="dropdown {{ $sbIsGuests ? 'open' : '' }}">
          <a href="javascript:void(0)">
            <i class="ri-team-line"></i>
            <span>Tamu Undangan</span>
            <span class="text-xs text-secondary-light ms-auto" style="margin-inline-end: 22px">{{ number_format($sbStats['recipients']) }}</span>
          </a>
          <ul class="sidebar-submenu">
            @foreach ($sbGuestCategories as $cat)
              <li class="{{ $sbItem($sbCategorySlug === $cat->slug) }}">
                <a href="{{ route('admin.recipients.index', ['categorySlug' => $cat->slug]) }}">
                  <i class="ri-circle-fill circle-icon w-auto"></i>
                  {{ $cat->title }}
                </a>
              </li>
            @endforeach
          </ul>
        </li>
      @else
        <li>
          <a href="{{ route('admin.categories.index') }}">
            <i class="ri-team-line"></i>
            <span>Tamu Undangan</span>
          </a>
        </li>
      @endif

      <li class="sidebar-menu-group-title">3 · Hari H</li>
      <li>
        <a href="{{ route('admin.checkin.manual.index') }}" class="{{ $sbItem(request()->routeIs('admin.checkin.manual.*')) }}">
          <i class="ri-user-follow-line"></i>
          <span>Check-in Manual</span>
        </a>
      </li>
      <li>
        <a href="{{ route('admin.checkin.scanner.index') }}" class="{{ $sbItem(request()->routeIs('admin.checkin.scanner.*')) }}">
          <i class="ri-qr-scan-2-line"></i>
          <span>Scanner QR</span>
        </a>
      </li>

      <li class="sidebar-menu-group-title">4 · Laporan</li>
      <li>
        <a href="{{ route('monitoring.mahasiswa') }}" class="{{ $sbItem(request()->routeIs('monitoring.mahasiswa*')) }}">
          <i class="ri-bar-chart-box-line"></i>
          <span>Rekap Mahasiswa</span>
        </a>
      </li>
      <li>
        <a href="{{ route('monitoring.private') }}" class="{{ $sbItem(request()->routeIs('monitoring.private*')) }}">
          <i class="ri-pie-chart-2-line"></i>
          <span>Rekap Tamu</span>
        </a>
      </li>

      <li class="sidebar-menu-group-title">Pengaturan</li>
      <li>
        <a href="{{ route('admin.events.index') }}" class="{{ $sbItem(request()->routeIs('admin.events.index', 'admin.events.create') || (request()->routeIs('admin.events.edit') && ! $sbIsEventEdit)) }}">
          <i class="ri-archive-stack-line"></i>
          <span>Semua Event</span>
        </a>
      </li>
      <li>
        <a href="{{ route('admin.study-programs.index') }}" class="{{ $sbItem(request()->routeIs('admin.study-programs.*')) }}">
          <i class="ri-building-2-line"></i>
          <span>Program Studi</span>
        </a>
      </li>
    </ul>
  </div>
</aside>
