@php
    /*
     * Penanda event yang sedang dikelola. Event dipilih sekali di navbar
     * (bukan lagi dropdown di setiap halaman).
     */
    $periods = $periods ?? ($adminPeriods ?? collect());
    $selectedId = $selectedId ?? ($selectedPeriodId ?? ($period?->id ?? null));
    $contextPeriod = $periods->firstWhere('id', (int) $selectedId) ?? ($currentPeriod ?? null);
    $previewUrl = $previewUrl ?? null;
    $hint = $hint ?? null;
    $isArchive = $contextPeriod && ! $contextPeriod->is_active;
@endphp
@if ($contextPeriod)
    <div class="alert {{ $isArchive ? 'alert-warning' : 'alert-primary' }} d-flex flex-wrap align-items-center gap-2 mb-24" role="alert">
        <i class="{{ $isArchive ? 'ri-archive-line' : 'ri-calendar-check-line' }} text-lg"></i>
        <span class="flex-grow-1">
            Data untuk <strong>{{ $contextPeriod->name }}</strong>
            @if ($isArchive)
                · event arsip, perubahan berlaku untuk event lama ini.
            @endif
            @if ($hint)
                <span class="d-none d-md-inline">· {{ $hint }}</span>
            @endif
        </span>
        @if ($previewUrl)
            <a href="{{ $previewUrl }}" target="_blank" rel="noopener" class="fw-semibold d-inline-flex align-items-center gap-1">
                <i class="ri-eye-line"></i> Preview
            </a>
        @endif
    </div>
@endif
