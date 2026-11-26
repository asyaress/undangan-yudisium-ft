{{-- Contoh: edudash/resources/views/layouts/partials/head.blade.php --}}
<meta charset="UTF-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="description" content="Dashboard admin Yudisium Fakultas Teknik Universitas Mulawarman">
<meta name="robots" content="noindex,nofollow">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<!-- Title -->
<title>@yield('title', 'Beranda') · FT Unmul</title>
<link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
<link rel="icon" type="image/png" href="{{ asset('edudash/images/favicon.png') }}" sizes="16x16">
<!-- remix icon font css  -->
<link rel="stylesheet" href="{{ asset('edudash/css/remixicon.css') }}">
<!-- BootStrap css -->
<link rel="stylesheet" href="{{ asset('edudash/css/lib/bootstrap.min.css') }}">
<!-- Apex Chart css -->
<link rel="stylesheet" href="{{ asset('edudash/css/lib/apexcharts.css') }}">
<!-- Data Table css -->
<link rel="stylesheet" href="{{ asset('edudash/css/lib/dataTables.min.css') }}">
<!-- Date picker css -->
<link rel="stylesheet" href="{{ asset('edudash/css/lib/flatpickr.min.css') }}">
<!-- Calendar css -->
<link rel="stylesheet" href="{{ asset('edudash/css/lib/full-calendar.css') }}">
<!-- calendar -->
<link rel="stylesheet" href="{{ asset('edudash/css/lib/calendar.css') }}">
<!-- main css -->
<link rel="stylesheet" href="{{ asset('edudash/css/style.css') }}">
