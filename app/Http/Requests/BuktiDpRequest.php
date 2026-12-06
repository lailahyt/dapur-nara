<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * Upload bukti transfer DP: foto jpg, png, atau webp, maksimal 2 MB.
 * Jenis file dibaca dari isi file (bukan dari ekstensi yang diketik pelanggan).
 */
class BuktiDpRequest extends FormRequest
{
    /** Kalau gagal, kembali ke halaman hasil cek status. */
    protected $redirectRoute = 'cek-status.hasil';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'bukti.required' => 'Pilih foto bukti transfer dulu.',
            'bukti.file' => 'Bukti transfer harus berupa foto.',
            'bukti.mimes' => 'Bukti transfer harus berupa foto jpg, png, atau webp.',
            'bukti.max' => 'Ukuran foto maksimal 2 MB. Kecilkan fotonya lalu kirim lagi.',
            'bukti.uploaded' => 'Foto gagal diunggah. Coba lagi, atau kirim bukti lewat WhatsApp.',
        ];
    }

    /**
     * Kalau PHP sendiri menolak file (sebelum Laravel memeriksanya), pesannya dibuat spesifik
     * dan penyebab teknisnya dicatat di storage/logs/laravel.log. Penyebab umum: foto lebih besar
     * dari upload_max_filesize di php.ini, atau folder sementara PHP (upload_tmp_dir) tidak ada
     * atau tidak bisa ditulis.
     */
    protected function failedValidation(Validator $validator): void
    {
        $berkas = $this->file('bukti');

        if ($berkas instanceof UploadedFile && ! $berkas->isValid()) {
            $kode = $berkas->getError();

            Log::warning('Upload bukti DP ditolak oleh PHP sebelum divalidasi', [
                'kode_error' => $kode,
                'pesan_php' => $berkas->getErrorMessage(),
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
                'upload_tmp_dir' => ini_get('upload_tmp_dir') ?: '(kosong, memakai ' . sys_get_temp_dir() . ')',
                'file_uploads' => ini_get('file_uploads'),
            ]);

            $validator->errors()->forget('bukti');
            $validator->errors()->add('bukti', self::pesanErrorUpload($kode));
        }

        parent::failedValidation($validator);
    }

    /** Pesan untuk pelanggan berdasarkan kode error upload PHP (UPLOAD_ERR_*). */
    public static function pesanErrorUpload(int $kode): string
    {
        return match ($kode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE =>
                'Foto terlalu besar untuk diterima server. Kecilkan fotonya (maksimal 2 MB) lalu kirim lagi.',
            UPLOAD_ERR_PARTIAL =>
                'Foto belum terkirim sempurna. Pastikan sinyal stabil lalu coba lagi.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION =>
                'Server sedang tidak bisa menyimpan foto. Kirim bukti lewat WhatsApp saja dulu, dan kabari admin.',
            default =>
                'Foto gagal diunggah. Coba lagi, atau kirim bukti lewat WhatsApp.',
        };
    }
}
