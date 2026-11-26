{{-- Contoh: edudash/resources/views/layouts/layout.blade.php --}}
<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    @include('layouts.partials.edudash-head')
    {{-- FontAwesome 4.7: ikon autosave di form event/kategori/tamu diganti JS lewat class fa fa-* --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <style>
        .sidebar-brand { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .sidebar-brand__logo { width: 38px; height: 38px; object-fit: contain; flex-shrink: 0; }
        .sidebar-brand__text { display: flex; flex-direction: column; line-height: 1.15; min-width: 0; }
        .sidebar-brand__text strong { font-size: 16px; color: var(--text-primary-light); letter-spacing: -0.01em; }
        .sidebar-brand__text small { font-size: 12px; color: var(--text-secondary-light); }
        .sidebar.active:not(:hover) .sidebar-brand__text { display: none; }
        .sidebar-count {
            margin-inline-start: auto; min-width: 26px; padding: 1px 8px; border-radius: 999px;
            background: var(--neutral-100); color: var(--text-secondary-light);
            font-size: 11px; font-weight: 700; text-align: center;
        }
        .sidebar-menu li > a.active-page .sidebar-count { background: rgba(255,255,255,.22); color: inherit; }
        .sidebar.active:not(:hover) .sidebar-count { display: none; }
        .sidebar-menu li.dropdown > a .sidebar-count { margin-inline-end: 18px; }
        .theme-customization__button { display: none !important; }
        .preview-shell { position: sticky; top: 132px; }
        @media (max-width: 1199px) { .preview-shell { position: static; } }
    </style>
    @stack('head')
</head>

<body class="admin-app">

    {{-- Wajib ada: edudash/js/app.js butuh .color-picker-btn. Tombol melayangnya disembunyikan. --}}
    @include('layouts.partials.theme-customizer')

    <div class="overlay bg-black bg-opacity-50 w-100 h-100 position-fixed z-9 visibility-hidden opacity-0 duration-300">
    </div>

    @include('layouts.partials.sidebar')

    <main class="dashboard-main">
        @include('layouts.partials.navbar')

        <div class="dashboard-main-body">
            {{-- Pola alert Bootstrap yang dipakai EduDash (notification-alert / komponen form) --}}
            @if (session('success'))
                <div class="alert alert-success bg-success-100 text-success-600 border-success-100 px-24 py-11 mb-24 radius-8" role="alert">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('warning'))
                <div class="alert alert-warning bg-warning-100 text-warning-600 border-warning-100 px-24 py-11 mb-24 radius-8" role="alert">
                    {{ session('warning') }}
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger bg-danger-100 text-danger-600 border-danger-100 px-24 py-11 mb-24 radius-8" role="alert">
                    {{ session('error') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger bg-danger-100 text-danger-600 border-danger-100 px-24 py-11 mb-24 radius-8" role="alert">
                    <strong>Ada input yang perlu diperbaiki.</strong>
                    <ul class="mb-0 mt-8">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>

        <footer class="d-footer">
            <div class="row align-items-center justify-content-between">
                <div class="col-auto">
                    <p class="mb-0">© {{ date('Y') }} Fakultas Teknik · Universitas Mulawarman</p>
                </div>
                <div class="col-auto">
                    <p class="mb-0">Panel Admin Undangan Yudisium</p>
                </div>
            </div>
        </footer>
    </main>

    @include('layouts.partials.edudash-scripts')

    <script>
        (function () {
            var slugify = function (value) {
                return String(value || '')
                    .normalize('NFKD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .toLowerCase()
                    .replace(/&/g, ' dan ')
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '')
                    .replace(/-{2,}/g, '-');
            };
            document.querySelectorAll('form').forEach(function (form) {
                var slugInput = form.querySelector('input[name="slug"]');
                if (!slugInput) return;
                var sourceInput = form.querySelector('[data-slug-source], input[name="name"], input[name="title"]');
                if (!sourceInput || sourceInput === slugInput) return;
                var manualSlug = false;
                var applySlug = function () {
                    if (manualSlug) return;
                    slugInput.value = slugify(sourceInput.value);
                };
                sourceInput.addEventListener('input', applySlug);
                slugInput.addEventListener('input', function () {
                    manualSlug = true;
                    slugInput.value = slugify(slugInput.value);
                });
                form.addEventListener('submit', function () {
                    if (!slugInput.value.trim()) slugInput.value = slugify(sourceInput.value);
                    else slugInput.value = slugify(slugInput.value);
                });
                if (!slugInput.value.trim()) applySlug();
            });
        })();
    </script>
    @stack('scripts')

</body>

</html>
