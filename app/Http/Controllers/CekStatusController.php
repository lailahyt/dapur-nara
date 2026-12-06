<?php

namespace App\Http\Controllers;

use App\Exceptions\AturanPesananException;
use App\Http\Requests\BuktiDpRequest;
use App\Http\Requests\CekStatusRequest;
use App\Models\Pesanan;
use App\Services\PesananService;
use App\Support\Pengaturan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Cek status pesanan untuk pelanggan, dan upload bukti transfer DP.
 *
 * Alurnya: pelanggan mengisi kode + nomor WhatsApp (periksa). Kalau cocok, id pesanan disimpan di session
 * selama 30 menit lalu pelanggan dialihkan ke halaman hasil. Halaman hasil dan upload bukti membaca
 * pesanan dari session, bukan dari id yang dikirim browser, jadi pelanggan hanya bisa menyentuh pesanannya sendiri.
 */
class CekStatusController extends Controller
{
    private const SESI = 'cek_status';
    private const MENIT_SESI = 30;

    /** Pesan gagal yang sama untuk semua sebab (kode tidak ada, nomor salah, nomor tidak valid). */
    private const PESAN_TIDAK_COCOK = 'Kode atau nomor tidak cocok. Periksa lagi lalu coba sekali lagi.';

    public function form(): View
    {
        return view('pesan.cek-status');
    }

    public function periksa(CekStatusRequest $request, PesananService $layanan): RedirectResponse
    {
        $data = $request->validated();
        $pesanan = $layanan->cariUntukCekStatus($data['kode'], $data['no_wa']);

        if ($pesanan === null) {
            return redirect()->route('cek-status')
                ->withInput($request->only('kode', 'no_wa'))
                ->withErrors(['umum' => self::PESAN_TIDAK_COCOK]);
        }

        // Ganti id session setelah berhasil membuktikan kepemilikan (mencegah pemakaian ulang session lama)
        $request->session()->regenerate();
        $request->session()->put(self::SESI, [
            'pesanan_id' => $pesanan->id,
            'sampai' => now()->addMinutes(self::MENIT_SESI)->getTimestamp(),
        ]);

        return redirect()->route('cek-status.hasil');
    }

    public function hasil(Request $request): View|RedirectResponse|Response
    {
        $pesanan = $this->pesananDariSesi($request);

        if ($pesanan === null) {
            return $this->sesiBerakhir();
        }

        // no-store: tombol Kembali di browser tidak menampilkan data pesanan dari cache
        return response()
            ->view('pesan.status', [
                'pesanan' => $pesanan,
                'rekening' => Pengaturan::get('rekening', []),
                'dpPersen' => (int) Pengaturan::get('dp_persen', 50),
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    public function unggahBukti(BuktiDpRequest $request, PesananService $layanan): RedirectResponse
    {
        $pesanan = $this->pesananDariSesi($request);

        if ($pesanan === null) {
            return $this->sesiBerakhir();
        }

        try {
            $layanan->simpanBuktiDp($pesanan, $request->file('bukti'));
        } catch (AturanPesananException $e) {
            return redirect()->route('cek-status.hasil')->withErrors([$e->kolom ?? 'umum' => $e->getMessage()]);
        }

        return redirect()->route('cek-status.hasil')
            ->with('sukses', 'Bukti transfer sudah terkirim. Kami akan memeriksanya lalu menandai DP diterima.');
    }

    /** Pesanan milik session ini, atau null kalau belum memeriksa atau sudah lewat 30 menit. */
    private function pesananDariSesi(Request $request): ?Pesanan
    {
        $data = $request->session()->get(self::SESI);

        if (! is_array($data) || ($data['sampai'] ?? 0) < now()->getTimestamp()) {
            $request->session()->forget(self::SESI);

            return null;
        }

        return Pesanan::with('items')->find($data['pesanan_id'] ?? null);
    }

    private function sesiBerakhir(): RedirectResponse
    {
        return redirect()->route('cek-status')
            ->withErrors(['umum' => 'Sesi cek status sudah berakhir. Masukkan kode dan nomor WhatsApp lagi.']);
    }
}
