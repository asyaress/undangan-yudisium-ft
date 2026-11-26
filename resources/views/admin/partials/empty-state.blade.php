@php
    $icon = $icon ?? 'ri-inbox-2-line';
    $title = $title ?? 'Belum ada data';
    $text = $text ?? 'Tambahkan data untuk mulai mengelola.';
    $ctaUrl = $ctaUrl ?? null;
    $ctaLabel = $ctaLabel ?? 'Tambah';
@endphp
<div class="admin-empty">
    <div class="admin-empty__icon" aria-hidden="true"><i class="{{ $icon }}"></i></div>
    <h6 class="fw-semibold">{{ $title }}</h6>
    <p>{{ $text }}</p>
    @if ($ctaUrl)
        <a href="{{ $ctaUrl }}" class="btn btn-primary-600 d-inline-flex align-items-center gap-2">
            <i class="ri-add-large-line"></i> {{ $ctaLabel }}
        </a>
    @endif
</div>
