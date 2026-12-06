<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Exceptions\AturanPesananException;
use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Services\KuotaService;
use App\Services\PesananService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pesanan di admin: daftar dengan saringan dan tiga kartu ringkasan, detail, ubah status bayar,
 * tandai selesai, batalkan (wajib alasan), dan melihat bukti DP.
 *
 * Aturan usaha (selesai hanya jika Lunas, batal wajib alasan, dan seterusnya) ada di
 * PesananService. Controller ini hanya membaca isian, memanggil service, dan menampilkan hasilnya.
 */
class PesananController extends Controller
{
    private const PER_HALAMAN = 20;

    public function index(Request $request, KuotaService $kuota): View
    {
        $saringan = $this->saringan($request);

        $daftar = Pesanan::query()
            ->withSum('items as total_box', 'jumlah')
            ->when($saringan['tanggal'], fn ($q, $tanggal) => $this->padaTanggal($q, $tanggal))
            ->when($saringan['status'], fn ($q, $status) => $q->where('status', $status->value))
            ->when($saringan['bayar'], fn ($q, $bayar) => $q->where('status_bayar', $bayar->value))
            ->when($saringan['cari'], function ($q, $cari) {
                // Escape % dan _ agar dibaca apa adanya, bukan karakter pola
                $pola = '%' . addcslashes($cari, '%_\\') . '%';
                $q->where(fn ($w) => $w->where('kode', 'like', $pola)
                    ->orWhere('nama_pemesan', 'like', $pola)
                    ->orWhere('no_wa', 'like', $pola));
            })
            ->orderByDesc('id')                  // pesanan terbaru di atas
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        $hariIni = now()->toDateString();

        return view('admin.pesanan.index', [
            'daftar' => $daftar,
            'saringan' => $saringan,
            'adaSaringan' => collect($saringan)->filter()->isNotEmpty(),
            'daftarStatus' => StatusPesanan::cases(),
            'daftarBayar' => StatusBayar::cases(),
            'hariIni' => $hariIni,
            // Tiga kartu ringkasan (tidak ikut saringan): yang harus disiapkan hari ini dan DP yang belum masuk
            'ringkasan' => [
                'pesananHariIni' => $this->padaTanggal(Pesanan::terpakaiKuota(), $hariIni)->count(),
                'boxHariIni' => $kuota->terpakaiPada($hariIni),
                'belumDp' => Pesanan::where('status', StatusPesanan::Dikonfirmasi->value)
                    ->where('status_bayar', StatusBayar::BelumDp->value)
                    ->count(),
            ],
        ]);
    }

    public function show(Pesanan $pesanan): View
    {
        $pesanan->load('items');

        return view('admin.pesanan.show', [
            'pesanan' => $pesanan,
            'adaBukti' => $this->adaBukti($pesanan),
        ]);
    }

    /** Ubah status bayar: Belum DP, DP diterima, atau Lunas. */
    public function statusBayar(Request $request, Pesanan $pesanan, PesananService $layanan): RedirectResponse
    {
        $data = $request->validate([
            'status_bayar' => ['required', Rule::enum(StatusBayar::class)],
        ], [
            'status_bayar.required' => 'Pilih status bayar.',
            'status_bayar.enum' => 'Status bayar tidak dikenal.',
        ]);

        $baru = StatusBayar::from($data['status_bayar']);

        try {
            $layanan->ubahStatusBayar($pesanan, $baru);
        } catch (AturanPesananException $e) {
            return $this->kembali($pesanan)->with('bahaya', $e->getMessage());
        }

        return $this->kembali($pesanan)->with('sukses', "Status bayar diubah menjadi {$baru->label()}.");
    }

    /** Tandai selesai. Hanya bisa kalau status bayar sudah Lunas (diperiksa di service). */
    public function selesai(Pesanan $pesanan, PesananService $layanan): RedirectResponse
    {
        try {
            $layanan->tandaiSelesai($pesanan);
        } catch (AturanPesananException $e) {
            return $this->kembali($pesanan)->with('bahaya', $e->getMessage());
        }

        return $this->kembali($pesanan)->with('sukses', 'Pesanan ditandai selesai.');
    }

    /** Batalkan pesanan. Alasan wajib. Kuota tanggal itu kembali dengan sendirinya. */
    public function batalkan(Request $request, Pesanan $pesanan, PesananService $layanan): RedirectResponse
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:500'],
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.max' => 'Alasan pembatalan maksimal 500 karakter.',
        ]);

        try {
            $layanan->batalkan($pesanan, $data['alasan']);
        } catch (AturanPesananException $e) {
            return $this->kembali($pesanan)->with('bahaya', $e->getMessage());
        }

        return $this->kembali($pesanan)->with('sukses', 'Pesanan dibatalkan dan kuota tanggal itu sudah kembali.');
    }

    /**
     * Tampilkan foto bukti DP. File disimpan di disk privat, jadi hanya bisa dibuka lewat rute ini
     * (yang wajib login). Dikirim "inline" dengan nosniff dan tanpa cache bersama.
     */
    public function bukti(Pesanan $pesanan): StreamedResponse
    {
        abort_unless($this->adaBukti($pesanan), 404);

        return Storage::disk(PesananService::DISK_BUKTI)->response($pesanan->bukti_dp, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // ------------------------------------------------------------------
    // Bagian dalam
    // ------------------------------------------------------------------

    private function kembali(Pesanan $pesanan): RedirectResponse
    {
        return redirect()->route('admin.pesanan.show', $pesanan);
    }

    private function adaBukti(Pesanan $pesanan): bool
    {
        return filled($pesanan->bukti_dp) && Storage::disk(PesananService::DISK_BUKTI)->exists($pesanan->bukti_dp);
    }

    /**
     * Pesanan yang diambil atau diantar pada satu tanggal ("Y-m-d"). Memakai rentang [tanggal, tanggal+1)
     * dengan teks biasa, karena kolom tanggal bisa tersimpan dengan jam 00:00:00 di SQLite (tes).
     */
    private function padaTanggal($query, string $tanggal)
    {
        $akhir = date('Y-m-d', strtotime($tanggal . ' +1 day'));

        return $query->where('tanggal_ambil', '>=', $tanggal)->where('tanggal_ambil', '<', $akhir);
    }

    /**
     * Baca saringan dari alamat. Nilai yang salah bentuk diabaikan (bukan error), jadi alamat
     * yang diketik atau disimpan sembarangan tetap menampilkan daftar.
     *
     * @return array{tanggal: ?string, status: ?StatusPesanan, bayar: ?StatusBayar, cari: ?string}
     */
    private function saringan(Request $request): array
    {
        $tanggal = $request->query('tanggal');
        $tanggal = is_string($tanggal)
            && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $b)
            && checkdate((int) $b[2], (int) $b[3], (int) $b[1])
            ? $tanggal : null;

        $status = $request->query('status');
        $bayar = $request->query('bayar');
        $cari = $request->query('cari');
        $cari = is_string($cari) ? mb_substr(trim($cari), 0, 100) : '';

        return [
            'tanggal' => $tanggal,
            'status' => is_string($status) ? StatusPesanan::tryFrom($status) : null,
            'bayar' => is_string($bayar) ? StatusBayar::tryFrom($bayar) : null,
            'cari' => $cari !== '' ? $cari : null,
        ];
    }
}
