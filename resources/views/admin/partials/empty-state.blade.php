@php
    $icon = $icon ?? 'ri-inbox-2-line';
    $title = $title ?? 'Belum ada data';
    $text = $text ?? 'Tambahkan data untuk mulai mengelola.';
    $ctaUrl = $ctaUrl ?? null;
    $ctaLabel = $ctaLabel ?? 'Tambah';
@endphp
<div class="text-center py-40 px-20">
    <div class="w-64-px h-64-px bg-primary-50 text-primary-600 rounded-circle d-flex justify-content-center align-items-center mx-auto mb-16 text-2xl" aria-hidden="true">
        <i class="{{ $icon }}"></i>
    </div>
    <h6 class="fw-semibold mb-8">{{ $title }}</h6>
    <p class="text-secondary-light mb-24 mx-auto" style="max-width:42ch">{{ $text }}</p>
    @if ($ctaUrl)
        <a href="{{ $ctaUrl }}" class="btn btn-primary-600 d-inline-flex align-items-center gap-2">
            <i class="ri-add-large-line"></i> {{ $ctaLabel }}
        </a>
    @endif
</div>
