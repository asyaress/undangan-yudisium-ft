@php
    $breadcrumbParent = trim($__env->yieldContent('breadcrumb_parent'));
    $breadcrumbActive = trim($__env->yieldContent('breadcrumb_active')) ?: trim($__env->yieldContent('title'));
    $pageSubtitle = trim($__env->yieldContent('page_subtitle'));
@endphp
{{-- Migrasi pola breadcrumb EduDash (student-list / index) --}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
    <div class="">
        <h6 class="fw-semibold mb-0">@yield('title', 'Dashboard')</h6>
        @if ($pageSubtitle !== '')
            <p class="text-neutral-600 mt-4 mb-0">{{ $pageSubtitle }}</p>
        @else
            <ul class="d-flex align-items-center gap-2">
                <li class="fw-medium">
                    <a href="{{ route('admin.dashboard') }}" class="d-flex align-items-center gap-1 hover-text-primary">
                        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                        Dashboard
                    </a>
                </li>
                @if ($breadcrumbParent !== '')
                    <li>
                        <iconify-icon icon="iconamoon:arrow-right-2-light" class="icon text-secondary-light"></iconify-icon>
                    </li>
                    <li class="fw-medium text-secondary-light">{{ $breadcrumbParent }}</li>
                @endif
                <li>
                    <iconify-icon icon="iconamoon:arrow-right-2-light" class="icon text-secondary-light"></iconify-icon>
                </li>
                <li class="fw-medium text-secondary-light">{{ $breadcrumbActive }}</li>
            </ul>
        @endif
    </div>
    @hasSection('page_actions')
        <div class="d-flex flex-wrap align-items-center gap-2 page_action">
            @yield('page_actions')
        </div>
    @endif
</div>
