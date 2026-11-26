@php
    $navPeriods = $adminPeriods ?? collect();
    $navCurrent = $currentPeriod ?? null;
    $navUser = auth()->user();
    $navInitial = strtoupper(mb_substr(trim($navUser?->name ?? 'A'), 0, 1));
@endphp
<div class="navbar-header shadow-1">
  <div class="d-flex align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3 min-w-0 flex-grow-1">
      <button type="button" class="sidebar-mobile-toggle" aria-label="Buka menu">
        <iconify-icon icon="heroicons:bars-3-solid" class="icon"></iconify-icon>
      </button>

      @auth
        <div class="dropdown event-switcher min-w-0">
          <button type="button" class="event-switcher__button" data-bs-toggle="dropdown" aria-expanded="false" @disabled($navPeriods->isEmpty())>
            <span class="event-switcher__icon"><i class="ri-calendar-event-line"></i></span>
            <span class="event-switcher__text">
              <span class="event-switcher__label">Event yang dikelola</span>
              <span class="event-switcher__name">{{ $navCurrent?->name ?? 'Belum ada event' }}</span>
            </span>
            @if ($navCurrent)
              <span class="admin-chip {{ $navCurrent->is_active ? 'admin-chip--ok' : 'admin-chip--mute' }} d-none d-md-inline-flex">
                {{ $navCurrent->is_active ? 'Aktif' : 'Arsip' }}
              </span>
            @endif
            <i class="ri-arrow-down-s-line event-switcher__caret"></i>
          </button>
          <div class="dropdown-menu event-switcher__menu p-8">
            <form method="post" action="{{ route('admin.event-context') }}">
              @csrf
              <input type="hidden" name="redirect" value="{{ url()->full() }}">
              <p class="event-switcher__hint">Semua menu mengikuti event yang dipilih.</p>
              @foreach ($navPeriods as $item)
                <button type="submit" name="period_id" value="{{ $item->id }}"
                  class="event-switcher__item {{ $navCurrent?->id === $item->id ? 'is-current' : '' }}">
                  <span class="event-switcher__item-name">{{ $item->name }}</span>
                  @if ($item->is_active)
                    <span class="admin-chip admin-chip--ok">Aktif</span>
                  @endif
                  @if ($navCurrent?->id === $item->id)
                    <i class="ri-check-line text-primary-600"></i>
                  @endif
                </button>
              @endforeach
            </form>
            <div class="border-top border-neutral-200 mt-8 pt-8">
              <a href="{{ route('admin.events.index') }}" class="event-switcher__item">
                <span class="event-switcher__item-name"><i class="ri-list-settings-line me-2"></i>Kelola semua event</span>
              </a>
              <a href="{{ route('admin.events.create') }}" class="event-switcher__item">
                <span class="event-switcher__item-name"><i class="ri-add-line me-2"></i>Buat event baru</span>
              </a>
            </div>
          </div>
        </div>
      @endauth
    </div>

    <div class="d-flex align-items-center gap-2 flex-shrink-0">
      @if ($navCurrent)
        <a href="{{ route('undangan.show', ['slug' => $navCurrent->slug]) }}" target="_blank" rel="noopener"
          class="btn btn-outline-primary-600 btn-sm d-none d-lg-inline-flex align-items-center gap-2">
          <i class="ri-external-link-line"></i> Lihat undangan
        </a>
      @endif
      <button type="button" data-theme-toggle
        class="w-40-px h-40-px bg-neutral-200 rounded-circle d-flex justify-content-center align-items-center" aria-label="Mode terang/gelap"></button>

      @auth
        <div class="dropdown">
          <button class="d-flex align-items-center gap-10" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="admin-avatar">{{ $navInitial }}</span>
            <span class="d-none d-lg-block text-start">
              <span class="h6 mb-0 text-md d-block text-primary-light">{{ $navUser->name ?? 'Admin' }}</span>
              <span class="text-secondary-light text-sm mb-0 d-block">Admin</span>
            </span>
          </button>
          <div class="dropdown-menu dropdown-menu-end to-top dropdown-menu-sm">
            <ul class="p-12">
              <li>
                <a href="{{ route('home') }}" target="_blank" rel="noopener"
                  class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-2 py-6">
                  <i class="ri-mail-open-line"></i> Halaman undangan publik
                </a>
              </li>
              <li>
                <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('navbar-logout-form').submit();"
                  class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-2 py-6">
                  <i class="ri-shut-down-line"></i> Keluar
                </a>
                <form id="navbar-logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                  @csrf
                </form>
              </li>
            </ul>
          </div>
        </div>
      @endauth
    </div>
  </div>
</div>
