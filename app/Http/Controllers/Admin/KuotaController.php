<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\KuotaRequest;
use App\Services\KuotaService;
use App\Support\Pengaturan;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Kelola kuota harian: lihat kuota, terpakai, dan sisa per tanggal, lalu ubah kuota
 * satu tanggal. Tanggal tanpa pengaturan memakai kuota harian bawaan.
 *
 * Halaman menampilkan satu minggu (Senin sampai Minggu) agar tabel tidak terlalu panjang.
 */
class KuotaController extends Controller
{
    /** Jumlah hari yang ditampilkan sekaligus. */
    private const HARI_PER_HALAMAN = 7;

    /** Minggu yang bisa dibuka: 13 minggu ke belakang (untuk melihat riwayat) sampai 52 minggu ke depan. */
    private const MINGGU_MUNDUR = 13;
    private const MINGGU_MAJU = 52;

    public function index(Request $request, KuotaService $kuota): View
    {
        $mingguIni = $this->awalMinggu(now());
        $palingAwal = $mingguIni->subWeeks(self::MINGGU_MUNDUR);
        $palingAkhir = $mingguIni->addWeeks(self::MINGGU_MAJU);

        $mulai = $this->mulaiDariAlamat($request->query('mulai'), $mingguIni, $palingAwal, $palingAkhir);
        $selesai = $mulai->addDays(self::HARI_PER_HALAMAN - 1);

        return view('admin.kuota.index', [
            'mulai' => $mulai,
            'selesai' => $selesai,
            'mingguIni' => $mingguIni,
            'mingguSebelumnya' => $mulai > $palingAwal ? $mulai->subWeek() : null,
            'mingguBerikutnya' => $mulai < $palingAkhir ? $mulai->addWeek() : null,
            'hari' => $kuota->rentang($mulai, self::HARI_PER_HALAMAN),
            'kuotaBawaan' => $kuota->kuotaBawaan(),
            'hariIni' => now()->startOfDay()->toImmutable(),
            'batasHari' => (int) Pengaturan::get('batas_hari', 2),
        ]);
    }

    public function update(KuotaRequest $request, KuotaService $kuota): RedirectResponse
    {
        $data = $request->validated();
        $tanggal = $data['tanggal'];

        try {
            $kuota->ubah($tanggal, (int) $data['kuota']);
        } catch (DomainException $e) {
            // Kuota baru di bawah jumlah box yang sudah dipesan
            return back()->withInput()->with('bahaya', $e->getMessage());
        }

        // Kembali ke minggu yang memuat tanggal tadi, langsung ke barisnya (berguna di HP)
        $mulai = $this->awalMinggu(CarbonImmutable::parse($tanggal))->toDateString();

        return redirect()
            ->to(route('admin.kuota.index', ['mulai' => $mulai]) . '#tgl-' . $tanggal)
            ->with('kuota_tersimpan', $tanggal);
    }

    /** Senin pada minggu yang memuat tanggal ini (minggu dimulai hari Senin). */
    private function awalMinggu(CarbonInterface $tanggal): CarbonImmutable
    {
        return $tanggal->toImmutable()->startOfDay()->startOfWeek(CarbonInterface::MONDAY);
    }

    /**
     * Ubah "2026-12-01" dari alamat menjadi hari Senin pada minggu itu. Nilai yang salah bentuk,
     * bukan tanggal yang ada (misalnya 2026-02-31), atau di luar batas diganti minggu ini,
     * jadi alamat yang diketik sembarangan tidak menimbulkan error.
     */
    private function mulaiDariAlamat(mixed $nilai, CarbonImmutable $bawaan, CarbonImmutable $awal, CarbonImmutable $akhir): CarbonImmutable
    {
        if (! is_string($nilai) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $nilai, $bagian)) {
            return $bawaan;
        }

        // Cek manual karena createFromFormat diam-diam membulatkan tanggal yang tidak ada
        if (! checkdate((int) $bagian[2], (int) $bagian[3], (int) $bagian[1])) {
            return $bawaan;
        }

        $mulai = $this->awalMinggu(CarbonImmutable::createFromFormat('!Y-m-d', $nilai));

        return ($mulai < $awal || $mulai > $akhir) ? $bawaan : $mulai;
    }
}
