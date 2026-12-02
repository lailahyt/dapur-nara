<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi form tambah dan ubah paket (admin). Rute ini sudah dilindungi middleware auth.
 */
class PaketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            // Rupiah per box, bilangan bulat. Batas bawah mencegah salah ketik (misalnya 25 bukan 25000).
            'harga' => ['required', 'integer', 'min:1000', 'max:1000000'],
            // Satu bahan per baris. Dipecah menjadi daftar di controller.
            'isi' => ['required', 'string', 'max:1000'],
            'sudah_termasuk' => ['nullable', 'string', 'max:100'],
            'foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'foto_alt' => ['nullable', 'string', 'max:200'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'harga.min' => 'Harga minimal Rp1.000. Tulis angka saja, tanpa titik.',
            'harga.integer' => 'Harga harus berupa angka bulat, tanpa titik atau huruf.',
            'isi.required' => 'Isi paket wajib diisi. Tulis satu bahan per baris.',
            'foto.mimes' => 'Foto harus berupa file jpg, png, atau webp.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
