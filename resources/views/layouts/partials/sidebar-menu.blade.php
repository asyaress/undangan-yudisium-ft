@php
    $isKelolaActive = request()->routeIs('admin.events.*', 'admin.participants.*', 'admin.study-programs.*', 'admin.categories.*');
    $isPrivateActive = request()->routeIs('admin.recipients.*');
    $isOpsActive = request()->routeIs('monitoring.*', 'checkin.*', 'admin.checkin.*', 'home', 'undangan.*');
@endphp
<ul class="sidebar-menu" id="sidebar-menu">
    <li>
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active-page' : '' }}">
            <i class="ri-dashboard-2-line"></i>
            <span>Dashboard</span>
        </a>
    </li>

    <li class="dropdown {{ $isKelolaActive ? 'open' : '' }}">
        <a href="javascript:void(0)">
            <i class="ri-database-2-line"></i>
            <span>Kelola Data</span>
        </a>
        <ul class="sidebar-submenu">
            <li class="{{ request()->routeIs('admin.events.*') ? 'active-page' : '' }}">
                <a href="{{ route('admin.events.index') }}">
                    <i class="ri-circle-fill circle-icon w-auto"></i>
                    Event Yudisium
                </a>
            </li>
            <li class="{{ request()->routeIs('admin.participants.*') ? 'active-page' : '' }}">
                <a href="{{ route('admin.participants.index') }}">
                    <i class="ri-circle-fill circle-icon w-auto"></i>
                    Mahasiswa
                </a>
            </li>
            <li class="{{ request()->routeIs('admin.study-programs.*') ? 'active-page' : '' }}">
                <a href="{{ route('admin.study-programs.index') }}">
                    <i class="ri-circle-fill circle-icon w-auto"></i>
                    Program Studi
                </a>
            </li>
            <li class="{{ request()->routeIs('admin.categories.*') ? 'active-page' : '' }}">
                <a href="{{ route('admin.categories.index') }}">
                    <i class="ri-circle-fill circle-icon w-auto"></i>
                    Kategori Undangan
                </a>
            </li>
        </ul>
    </li>

    @if (isset($privateCategories) && $privateCategories->isNotEmpty() && isset($adminPeriods) && $adminPeriods->isNotEmpty())
        @php
            $currentPeriodId = request()->routeIs('admin.recipients.*')
                ? (request()->integer('period_id') ?: ($activePeriod?->id))
                : null;
            $currentCategorySlug = request()->routeIs('admin.recipients.index')
                ? request()->route('categorySlug')
                : null;
        @endphp
        <li class="dropdown {{ $isPrivateActive ? 'open' : '' }}">
            <a href="javascript:void(0)">
                <i class="ri-mail-send-line"></i>
                <span>Undangan Private</span>
            </a>
            <ul class="sidebar-submenu">
                @foreach ($adminPeriods as $period)
                    <li>
                        <span class="menu-section-label">
                            {{ $period->name }}
                            @if ($period->is_active)
                                · aktif
                            @endif
                        </span>
                    </li>
                    @forelse ($privateCategories->where('period_id', $period->id) as $cat)
                        <li class="{{ $currentPeriodId == $period->id && $currentCategorySlug === $cat->slug ? 'active-page' : '' }}">
                            <a href="{{ route('admin.recipients.index', ['categorySlug' => $cat->slug, 'period_id' => $period->id]) }}">
                                <i class="ri-circle-fill circle-icon w-auto"></i>
                                {{ $cat->title }}
                            </a>
                        </li>
                    @empty
                        <li>
                            <a href="{{ route('admin.categories.index', ['period_id' => $period->id]) }}">
                                <i class="ri-circle-fill circle-icon w-auto"></i>
                                Atur kategori private
                            </a>
                        </li>
                    @endforelse
                @endforeach
            </ul>
        </li>
    @endif

    <li class="dropdown {{ $isOpsActive ? 'open' : '' }}">
        <a href="javascript:void(0)">
            <i class="ri-pulse-line"></i>
            <span>Operasional</span>
        </a>
        <ul class="sidebar-submenu">
            <li class="{{ request()->routeIs('monitoring.mahasiswa') ? 'active-page' : '' }}">
                <a href="{{ route('monitoring.mahasiswa') }}">
                    <i class="ri-circle-fill circle-icon w-auto"></i>
                    Monitoring Mahasiswa
                </a>
            </li>
            <li class="{{ request()->routeIs('monitoring.private') ? 'active-page' : '' }}">
                <a href="{{ route('monitoring.private') }}">
                    <i class="ri-circle-fill circle-icon w-auto"></i>
                    Monitoring Private
                </a>
            </li>
            <li class="{{ request()->routeIs('admin.checkin.*') ? 'active-page' : '' }}">
                <a href="{{ route('admin.checkin.manual.index') }}">
                    <i class="ri-circle-fill circle-icon w-auto"></i>
                    Check-in Manual
                </a>
            </li>
            <li class="{{ request()->routeIs('home', 'undangan.*') ? 'active-page' : '' }}">
                <a href="{{ route('home') }}">
                    <i class="ri-circle-fill circle-icon w-auto"></i>
                    Arsip Publik
                </a>
            </li>
        </ul>
    </li>

    @guest
        <li>
            <a href="{{ route('login') }}" class="{{ request()->routeIs('login*') ? 'active-page' : '' }}">
                <i class="ri-lock-line"></i>
                <span>Login Admin</span>
            </a>
        </li>
    @endguest
</ul>
