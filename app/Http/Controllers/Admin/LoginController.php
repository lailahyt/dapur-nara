<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Masuk dan keluar admin. Tidak ada pendaftaran: akun dibuat lewat AdminSeeder.
 * Rute login dibatasi 5 percobaan per menit (pembatas "login" di AppServiceProvider).
 */
class LoginController extends Controller
{
    public function create(): View
    {
        return view('admin.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($data)) {
            // Pesan sengaja tidak menyebut mana yang salah (email atau kata sandi).
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        // Ganti ID session setelah masuk (mencegah session fixation).
        $request->session()->regenerate();

        return redirect()->intended(route('admin.pesanan.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
