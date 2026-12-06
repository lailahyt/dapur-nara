<?php

namespace App\Http\Controllers;

use App\Services\KuotaService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /kuota?bulan=YYYY-MM : kuota, terpakai, sisa, dan status tiap tanggal dalam satu bulan,
 * untuk kalender di form pesan. Tanpa ?bulan= dipakai bulan ini.
 *
 * Bulan yang bisa diminta: bulan ini sampai 12 bulan ke depan. Di luar itu dijawab 422,
 * karena kalender pelanggan tidak butuh dan tidak perlu membuka data lama.
 */
class KuotaBulanController extends Controller
{
    private const BULAN_MAJU = 12;

    public function __invoke(Request $request, KuotaService $kuota): JsonResponse
    {
        $iniBulan = now()->startOfMonth()->toImmutable();
        $nilai = $request->query('bulan');

        if ($nilai === null || $nilai === '') {
            $bulan = $iniBulan;
        } elseif (is_string($nilai) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $nilai)) {
            $bulan = CarbonImmutable::createFromFormat('!Y-m', $nilai);
        } else {
            return $this->tolak('Format bulan harus YYYY-MM, misalnya 2026-12.');
        }

        if ($bulan < $iniBulan || $bulan > $iniBulan->addMonths(self::BULAN_MAJU)) {
            return $this->tolak('Bulan di luar jangkauan. Pilih bulan ini sampai ' . self::BULAN_MAJU . ' bulan ke depan.');
        }

        return response()->json($kuota->bulan($bulan));
    }

    private function tolak(string $pesan): JsonResponse
    {
        return response()->json(['pesan' => $pesan], 422);
    }
}
