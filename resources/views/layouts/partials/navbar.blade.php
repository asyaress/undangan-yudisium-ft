{{-- Contoh struktur: edudash/resources/views/layouts/partials/navbar.blade.php (tanpa flag/notif dummy) --}}
@php
    $navPeriods = $adminPeriods ?? collect();
    $navCurrent = $currentPeriod ?? null;
    $navUser = auth()->user();
    $navInitial = strtoupper(mb_substr(trim($navUser?->name ?? 'A'), 0, 1));
@endphp
<div class="navbar-header shadow-1">
  <div class="row align-items-center justify-content-between">
    <div class="col-auto">
      <div class="d-flex flex-wrap align-items-center gap-4">
        <button type="button" class="sidebar-mobile-toggle" aria-label="Sidebar Mobile Toggler Button">
          <iconify-icon icon="heroicons:bars-3-solid" class="icon"></iconify-icon>
        </button>

        @auth
          <div class="dropdown">
            <button
              class="bg-neutral-50 border border-neutral-200 radius-8 d-flex align-items-center gap-2 px-12 py-8 text-start"
              type="button" data-bs-toggle="dropdown" aria-expanded="false" @disabled($navPeriods->isEmpty())>
              <span class="w-36-px h-36-px bg-primary-50 text-primary-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                <i class="ri-calendar-event-line"></i>
              </span>
              <span class="d-none d-sm-block" style="min-width:0;max-width:min(42ch,48vw);">
                <span class="text-xs text-secondary-light d-block">Event yang dikelola</span>
                <span class="text-sm fw-semibold text-primary-light d-block text-truncate">{{ $navCurrent?->name ?? 'Belum ada event' }}</span>
              </span>
              @if ($navCurrent)
                <span class="bg-{{ $navCurrent->is_active ? 'success' : 'neutral' }}-100 text-{{ $navCurrent->is_active ? 'success' : 'secondary' }}-600 text-xs fw-semibold px-8 py-2 radius-4 d-none d-md-inline-flex">
                  {{ $navCurrent->is_active ? 'Aktif' : 'Arsip' }}
                </span>
              @endif
              <i class="ri-arrow-down-s-line text-secondary-light"></i>
            </button>
            <div class="dropdown-menu to-top dropdown-menu-lg p-12">
              <form method="post" action="{{ route('admin.event-context') }}">
                @csrf
                <input type="hidden" name="redirect" value="{{ url()->full() }}">
                <p class="text-xs text-secondary-light mb-8 px-4">Semua menu mengikuti event yang dipilih.</p>
                @foreach ($navPeriods as $item)
                  <button type="submit" name="period_id" value="{{ $item->id }}"
                    class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center justify-content-between gap-2 py-8 {{ $navCurrent?->id === $item->id ? 'bg-primary-50 text-primary-600' : '' }}">
                    <span class="text-sm fw-medium text-truncate">{{ $item->name }}</span>
                    <span class="d-inline-flex align-items-center gap-2 flex-shrink-0">
                      @if ($item->is_active)
                        <span class="bg-success-100 text-success-600 text-xs fw-semibold px-8 py-2 radius-4">Aktif</span>
                      @endif
                      @if ($navCurrent?->id === $item->id)
                        <i class="ri-check-line text-primary-600"></i>
                      @endif
                    </span>
                  </button>
                @endforeach
              </form>
              <div class="border-top border-neutral-200 mt-8 pt-8">
                <a href="{{ route('admin.events.index') }}"
                  class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-2 py-6">
                  <i class="ri-list-settings-line"></i> Kelola semua event
                </a>
                <a href="{{ route('admin.events.create') }}"
                  class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-2 py-6">
                  <i class="ri-add-line"></i> Buat event baru
                </a>
              </div>
            </div>
          </div>
        @endauth
      </div>
    </div>

    <div class="col-auto">
      <div class="d-flex flex-wrap align-items-center gap-3">
        @if ($navCurrent)
          <a href="{{ route('undangan.show', ['slug' => $navCurrent->slug]) }}" target="_blank" rel="noopener"
            class="btn btn-outline-primary-600 btn-sm d-none d-lg-inline-flex align-items-center gap-2">
            <i class="ri-external-link-line"></i> Lihat undangan
          </a>
        @endif

        <button type="button" data-theme-toggle
          class="w-40-px h-40-px bg-neutral-200 rounded-circle d-flex justify-content-center align-items-center"
          aria-label="Dark & Light Mode Button"></button>

        @auth
          <div class="dropdown">
            <button class="d-flex align-items-center gap-10" type="button" data-bs-toggle="dropdown" aria-expanded="false">
              <span class="w-40-px h-40-px bg-primary-600 text-white rounded-circle d-flex justify-content-center align-items-center fw-semibold">
                {{ $navInitial }}
              </span>
              <span class="d-none d-lg-block text-start">
                <span class="h6 mb-0 text-md d-block text-primary-light">{{ $navUser->name ?? 'Admin' }}</span>
                <span class="text-secondary-light text-sm mb-0 d-block">Admin</span>
              </span>
            </button>
            <div class="dropdown-menu to-top dropdown-menu-sm">
              <ul class="p-12">
                <li>
                  <a href="{{ route('home') }}" target="_blank" rel="noopener"
                    class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-2 py-6">
                    <i class="ri-mail-open-line"></i>
                    Halaman undangan publik
                  </a>
                </li>
                <li>
                  <a href="{{ route('logout') }}"
                    onclick="event.preventDefault(); document.getElementById('navbar-logout-form').submit();"
                    class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-2 py-6">
                    <i class="ri-shut-down-line"></i>
                    Keluar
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
</div>
