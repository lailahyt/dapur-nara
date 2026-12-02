@php($punyaError = $errors->any())
{{-- Judul tab untuk partial kepala (yield 'judul') --}}
@section('judul', 'Masuk')
<!DOCTYPE html>
<html lang="id">

<head>
    @include('admin.partials.kepala')
</head>

<body class="admin admin-tamu">
    <a class="lompat-ke-isi" href="#konten">Lewati ke isi halaman</a>

    <main class="login-tengah" id="konten">
        <div class="kartu-garis login-kartu">

            <div class="login-logo">
                <svg class="logo-ikon" width="40" height="40" viewBox="0 0 32 32" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    aria-hidden="true">
                    <path d="M4 15H28A12 12 0 0 1 4 15Z" />
                    <path d="M11 10c0-2 2-2 2-4M18 10c0-2 2-2 2-4" />
                </svg>
                <span>{{ config('katering.nama') }}</span>
            </div>

            <h1 class="login-judul">Masuk Admin</h1>

            {{-- Ringkasan error di atas form. Fokus pindah ke sini (lihat admin.js) --}}
            @if ($punyaError)
                <div class="notif notif-bahaya" role="alert" tabindex="-1" data-fokus-error id="ringkasan-error">
                    @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 20])
                    <p>{{ $errors->first() }}</p>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login') }}" novalidate>
                @csrf

                <div class="kolom">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                        autocomplete="username" inputmode="email" required @unless ($punyaError) autofocus @endunless
                        class="@error('email') kolom-salah @enderror"
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')
                        <p class="kolom-error" id="email-error">
                            @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 18])
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <div class="kolom">
                    <label for="password">Kata sandi</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" required
                        class="@error('password') kolom-salah @enderror"
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    @error('password')
                        <p class="kolom-error" id="password-error">
                            @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 18])
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <button type="submit" class="btn-pil login-tombol">Masuk</button>
            </form>
        </div>

        <p class="login-kembali"><a href="{{ route('beranda') }}">Kembali ke beranda</a></p>
    </main>

    <script src="{{ asset('js/admin.js') }}" defer></script>
</body>

</html>
