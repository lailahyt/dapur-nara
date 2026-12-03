<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/**
 * Validasi ubah kuota satu tanggal (admin). Rute ini sudah dilindungi middleware auth.
 */
class KuotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        // Batas tanggal sama dengan batas navigasi di halaman Kuota (52 minggu ke depan)
        $palingJauh = now()->startOfWeek(Carbon::MONDAY)->addWeeks(52)->endOfWeek(Carbon::SUNDAY)->toDateString();

        return [
            // Tanggal yang sudah lewat tidak bisa diubah (tanggal hari ini masih boleh)
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . now()->toDateString(), 'before_or_equal:' . $palingJauh],
            // 0 berarti tanggal ditutup
            'kuota' => ['required', 'integer', 'min:0', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal tidak terbaca. Muat ulang halaman lalu coba lagi.',
            'tanggal.date_format' => 'Tanggal tidak terbaca. Muat ulang halaman lalu coba lagi.',
            'tanggal.after_or_equal' => 'Tanggal yang sudah lewat tidak bisa diubah.',
            'tanggal.before_or_equal' => 'Tanggal terlalu jauh ke depan. Kuota hanya bisa diatur sampai 12 bulan ke depan.',
            'kuota.required' => 'Kuota wajib diisi. Isi 0 untuk menutup tanggal.',
            'kuota.integer' => 'Kuota harus berupa angka bulat.',
            'kuota.min' => 'Kuota tidak boleh kurang dari 0.',
            'kuota.max' => 'Kuota maksimal :max box per tanggal.',
        ];
    }
}
