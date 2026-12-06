<?php

namespace App\Http\Requests;

use App\Enums\MetodeAmbil;
use App\Exceptions\AturanPesananException;
use App\Services\PesananService;
use App\Support\Katering;
use App\Support\Pengaturan;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi form pesanan dari pelanggan (DESIGN 3.7).
 *
 * Request ini memeriksa bentuk isian dan aturan yang bisa dicek tanpa mengunci data
 * (minimal box, batas H-), supaya semua kesalahan tampil sekaligus. Kuota dan harga
 * diperiksa PesananService di dalam transaksi, karena itu harus memakai data terbaru.
 */
class PesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Form mengirim SEMUA paket (yang tidak dipesan berjumlah 0). Baris yang jumlahnya
     * kosong atau 0 dibuang di sini. Kunci urutannya dipertahankan, jadi pesan error
     * "items.1.jumlah" tetap menunjuk baris yang benar di form.
     */
    protected function prepareForValidation(): void
    {
        $items = $this->input('items');

        if (is_array($items)) {
            $this->merge(['items' => array_filter($items, function ($baris) {
                $jumlah = is_array($baris) ? trim((string) ($baris['jumlah'] ?? '')) : '';

                return $jumlah !== '' && $jumlah !== '0';
            })]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $antar = $this->input('metode') === MetodeAmbil::Antar->value;

        return [
            'nama_pemesan' => ['required', 'string', 'max:100'],
            'no_wa' => ['required', 'string', 'max:30', function (string $atribut, mixed $nilai, \Closure $gagal) {
                if (Katering::normalisasiWa((string) $nilai) === null) {
                    $gagal('Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.');
                }
            }],
            'items' => ['required', 'array', 'min:1'],
            'items.*.paket_id' => ['required', 'integer', Rule::exists('paket', 'id')->where('aktif', true)],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:1000'],
            'tanggal_ambil' => ['required', 'date_format:Y-m-d'],
            'jam' => ['required', Rule::in(Pengaturan::get('jam', []))],
            'metode' => ['required', Rule::enum(MetodeAmbil::class)],
            // Area dan alamat hanya diperiksa kalau diantar. Kalau ambil sendiri, isiannya diabaikan.
            'area' => $antar ? ['required', Rule::in(Pengaturan::get('kecamatan', []))] : ['nullable'],
            'alamat' => $antar ? ['required', 'string', 'max:300'] : ['nullable'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** Aturan usaha yang tidak butuh kunci data: minimal box dan batas H-. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $layanan = app(PesananService::class);
            $kesalahan = $validator->errors();

            if (! $kesalahan->has('items') && ! $kesalahan->has('items.*')) {
                $totalBox = collect($this->input('items', []))->sum(fn ($baris) => (int) ($baris['jumlah'] ?? 0));
                $this->cobaPeriksa($validator, fn () => $layanan->periksaMinimal($totalBox));
            }

            if (! $kesalahan->has('tanggal_ambil')) {
                $this->cobaPeriksa($validator, fn () => $layanan->periksaTanggalAmbil($this->input('tanggal_ambil')));
            }
        }];
    }

    private function cobaPeriksa(Validator $validator, \Closure $periksa): void
    {
        try {
            $periksa();
        } catch (AturanPesananException $e) {
            $validator->errors()->add($e->kolom ?? 'umum', $e->getMessage());
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $paketTidakAda = 'Ada paket yang sudah tidak tersedia. Muat ulang halaman lalu pilih lagi.';
        $jumlahSalah = 'Jumlah tiap paket harus bilangan bulat, minimal 1.';

        return [
            'nama_pemesan.required' => 'Nama wajib diisi.',
            'nama_pemesan.max' => 'Nama maksimal 100 karakter.',
            'no_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'no_wa.max' => 'Nomor WhatsApp terlalu panjang.',
            'items.required' => 'Pilih minimal satu paket.',
            'items.array' => 'Pilih minimal satu paket.',
            'items.min' => 'Pilih minimal satu paket.',
            'items.*.paket_id.required' => $paketTidakAda,
            'items.*.paket_id.integer' => $paketTidakAda,
            'items.*.paket_id.exists' => $paketTidakAda,
            'items.*.jumlah.required' => $jumlahSalah,
            'items.*.jumlah.integer' => $jumlahSalah,
            'items.*.jumlah.min' => $jumlahSalah,
            'items.*.jumlah.max' => 'Jumlah satu paket maksimal 1000 box.',
            'tanggal_ambil.required' => 'Pilih tanggal ambil atau antar.',
            'tanggal_ambil.date_format' => 'Pilih tanggal ambil atau antar.',
            'jam.required' => 'Pilih jam ambil atau antar.',
            'jam.in' => 'Jam yang dipilih tidak tersedia.',
            'metode.required' => 'Pilih cara pengambilan: ambil sendiri atau diantar.',
            'metode.enum' => 'Pilih cara pengambilan: ambil sendiri atau diantar.',
            'area.required' => 'Pilih kecamatan tujuan pengantaran.',
            'area.in' => 'Pilih kecamatan tujuan pengantaran.',
            'alamat.required' => 'Alamat pengantaran wajib diisi.',
            'alamat.max' => 'Alamat maksimal 300 karakter.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}
