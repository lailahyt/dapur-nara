<?php

namespace App\Http\Controllers;

use App\Exceptions\AturanPesananException;
use App\Http\Requests\PesananRequest;
use App\Models\Paket;
use App\Services\KuotaService;
use App\Services\PesananService;
use App\Support\Pengaturan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Form pre-order untuk pelanggan: GET /pesan (tampilkan) dan POST /pesan (simpan).
 * Aturan usaha ada di PesananService, controller ini hanya menghubungkan form dengannya.
 */
class PemesananController extends Controller
{
    /** Kalender bisa dibuka sampai sekian bulan ke depan (sama dengan batas JSON kuota). */
    private const BULAN_MAJU = 12;

    public function create(Request $request, KuotaService $kuota): View
    {
        $paket = Paket::tampil()->get();
        $minimal = (int) Pengaturan::get('minimal_box', 20);

        // ?paket=kode: paket itu langsung terisi sebanyak minimal. Kode yang tidak dikenal diabaikan.
        $terpilih = $paket->firstWhere('kode', $request->query('paket'));

        $iniBulan = now()->startOfMonth();

        return view('pesan.form', [
            'paket' => $paket,
            'jumlahAwal' => $terpilih ? [$terpilih->id => $minimal] : [],
            'minimal' => $minimal,
            'dpPersen' => (int) Pengaturan::get('dp_persen', 50),
            'batasHari' => (int) Pengaturan::get('batas_hari', 2),
            'batasJamDp' => (int) Pengaturan::get('batas_jam_dp', 24),
            'jamList' => Pengaturan::get('jam', []),
            'kecamatan' => Pengaturan::get('kecamatan', []),
            'bulanAwal' => $iniBulan->format('Y-m'),
            'bulanAkhir' => $iniBulan->addMonths(self::BULAN_MAJU)->format('Y-m'),
            // Bulan yang dibuka pertama: bulan dari tanggal paling awal yang boleh dipesan
            'bulanBuka' => $kuota->tanggalPalingAwal()->format('Y-m'),
        ]);
    }

    public function store(PesananRequest $request, PesananService $layanan): RedirectResponse
    {
        try {
            $pesanan = $layanan->buat($request->validated());
        } catch (AturanPesananException $e) {
            // Kuota habis atau aturan lain yang baru ketahuan saat menyimpan.
            // Isian tetap terisi, pesan tampil di dekat kolom yang bermasalah.
            return back()->withInput()->withErrors([$e->kolom ?? 'umum' => $e->getMessage()]);
        }

        // Tautan bertanda tangan berlaku 1 jam: hanya yang baru memesan yang bisa membukanya
        return redirect()->to(URL::temporarySignedRoute(
            'pesanan.berhasil',
            now()->addHour(),
            ['kode' => $pesanan->kode],
        ));
    }
}
