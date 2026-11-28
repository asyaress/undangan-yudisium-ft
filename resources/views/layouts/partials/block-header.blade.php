{{-- Contoh: blok atas edudash/resources/views/student-list.blade.php --}}
@php
    // @section('x', 'teks') sudah di-escape Blade; decode dulu supaya {{ }} di bawah tidak escape dua kali (&amp;amp;).
    $sectionText = fn (string $name) => trim(html_entity_decode($__env->yieldContent($name), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $breadcrumbParent = $sectionText('breadcrumb_parent');
    $breadcrumbActive = $sectionText('breadcrumb_active') ?: $sectionText('title');
    $pageSubtitle = $sectionText('page_subtitle');
@endphp
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-16">
    <div class="">
        <h6 class="fw-semibold mb-0">@yield('title', 'Beranda')</h6>
        @if ($pageSubtitle !== '')
            <p class="text-neutral-600 mt-4 mb-0">{{ $pageSubtitle }}</p>
        @endif
        <ul class="d-flex align-items-center gap-2 {{ $pageSubtitle !== '' ? 'mt-8' : '' }}">
            <li class="fw-medium">
                <a href="{{ route('admin.dashboard') }}" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Beranda
                </a>
            </li>
            @if ($breadcrumbParent !== '')
                <li>
                    <iconify-icon icon="iconamoon:arrow-right-2-light" class="icon text-secondary-light"></iconify-icon>
                </li>
                <li class="fw-medium text-secondary-light">{{ $breadcrumbParent }}</li>
            @endif
            @if ($breadcrumbActive !== '' && $breadcrumbActive !== 'Beranda')
                <li>
                    <iconify-icon icon="iconamoon:arrow-right-2-light" class="icon text-secondary-light"></iconify-icon>
                </li>
                <li class="fw-medium text-secondary-light">{{ $breadcrumbActive }}</li>
            @endif
        </ul>
    </div>
    @hasSection('page_actions')
        <div class="d-flex flex-wrap align-items-center gap-2 page_action">
            @yield('page_actions')
        </div>
    @endif
</div>
