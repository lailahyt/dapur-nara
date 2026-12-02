{{-- Bagian <head> yang sama untuk layout admin dan halaman login.
     Halaman admin tidak boleh masuk Google, dan CSS admin hanya dimuat di sini. --}}
<meta charset="utf-8">
{{-- viewport-fit=cover: agar env(safe-area-inset-bottom) bekerja di HP berponi, untuk navigasi bawah --}}
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#F6EFE6">

<title>@yield('judul', 'Admin') | Admin {{ config('katering.nama') }}</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600&family=Poppins:wght@400;500;600&display=swap"
    rel="stylesheet">

{{-- Bootstrap (untuk menu pengguna), token dan komponen bersama, lalu CSS admin (terakhir agar bisa menimpa) --}}
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="{{ asset('css/style.css') }}" rel="stylesheet">
<link href="{{ asset('css/admin.css') }}" rel="stylesheet">
@stack('kepala')
