<!-- meta tags and other links -->
<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    @include('layouts.partials.edudash-head')
    {{-- Bridge kecil agar halaman admin lama (badge BS4, FA, form) tetap terbaca --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <style>
        .badge.good { background: rgba(15,118,110,0.1); color: #0f766e; }
        .badge.warn { background: rgba(180,83,9,0.1); color: #b45309; }
        .badge.bad  { background: rgba(185,28,28,0.1); color: #b91c1c; }
        .badge-success, .badge-primary { background: rgba(37,161,148,0.12); color: #0f766e; }
        .badge-warning { background: rgba(245,158,11,0.14); color: #b45309; }
        .badge-info { background: rgba(72,127,255,0.12); color: #2563eb; }
        .badge-secondary, .badge-dark { background: #f3f4f6; color: #4b5563; }
        .badge-danger { background: rgba(185,28,28,0.12); color: #b91c1c; }
        .ml-1 { margin-left: .25rem !important; }
        .ml-2 { margin-left: .5rem !important; }
        .mr-1 { margin-right: .25rem !important; }
        .mr-2 { margin-right: .5rem !important; }
        .yud-field label { margin: 0 0 6px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #6b7280; }
        .yud-field input, .yud-field textarea, .yud-field select { width: 100%; min-height: 42px; padding: 10px 12px; border: 1px solid #e5e7eb; border-radius: 8px; background: #fff; }
        .yud-field textarea { min-height: 100px; resize: vertical; }
        .yud-link-box { display: flex; gap: 8px; margin-top: 8px; }
        .yud-link-box input { flex: 1; font-size: 12px; background: #f8fafc; }
        .dashboard-main-body .card > .header { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:16px 20px 0; border:0; background:transparent; }
        .dashboard-main-body .card > .header h2 { margin:0; font-size:16px; font-weight:700; color:#111827; }
        .dashboard-main-body .card > .body { padding:16px 20px 20px; }
        .app-flash { margin-bottom: 16px; }
        .app-flash .alert { margin: 0; border-radius: 12px; }
    </style>
    @include('admin.partials.styles')
    @include('admin.partials.ux')
    @include('admin.partials.workspace-styles')
    @stack('head')
</head>

<body class="admin-ux admin-app">

    {{-- Panel tema bawaan EduDash tetap dimuat (dibutuhkan edudash/js/app.js), tombol melayangnya disembunyikan. --}}
    @include('layouts.partials.theme-customizer')

    <div class="overlay bg-black bg-opacity-50 w-100 h-100 position-fixed z-9 visibility-hidden opacity-0 duration-300">
    </div>

    @include('layouts.partials.sidebar')

    <main class="dashboard-main">
        @include('layouts.partials.navbar')

        <div class="dashboard-main-body">
            @if (session('success'))
                <div class="app-flash"><div class="alert alert-success">{{ session('success') }}</div></div>
            @endif
            @if (session('warning'))
                <div class="app-flash"><div class="alert alert-warning">{{ session('warning') }}</div></div>
            @endif
            @if (session('error'))
                <div class="app-flash"><div class="alert alert-danger">{{ session('error') }}</div></div>
            @endif
            @if ($errors->any())
                <div class="app-flash">
                    <div class="alert alert-danger">
                        <strong>Ada input yang perlu diperbaiki.</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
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
                    <p class="mb-0 text-secondary-light">Panel Admin Undangan Yudisium</p>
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
