<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Isian form cek status: kode pesanan dan nomor WhatsApp.
 * Hanya memeriksa bahwa keduanya terisi. Kecocokannya diperiksa PesananService::cariUntukCekStatus(),
 * dan pesan gagalnya sengaja sama untuk semua sebab.
 */
class CekStatusRequest extends FormRequest
{
    /** Kalau gagal, kembali ke form (bukan halaman sebelumnya yang bisa saja halaman lain). */
    protected $redirectRoute = 'cek-status';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:30'],
            'no_wa' => ['required', 'string', 'max:30'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kode.required' => 'Isi kode pesananmu.',
            'no_wa.required' => 'Isi nomor WhatsApp yang dipakai saat memesan.',
            'kode.max' => 'Kode pesanan terlalu panjang.',
            'no_wa.max' => 'Nomor WhatsApp terlalu panjang.',
        ];
    }
}
