<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaketRequest;
use App\Models\Paket;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Kelola paket: daftar, tambah, ubah, aktif atau nonaktif, unggah foto.
 *
 * Paket tidak pernah dihapus. Paket yang dinonaktifkan hilang dari beranda dan form pesanan,
 * tetapi pesanan lama tetap utuh (nama dan harga disalin ke item_pesanan saat dipesan).
 */
class PaketController extends Controller
{
    public function index(): View
    {
        // Semua paket, termasuk yang nonaktif
        return view('admin.paket.index', [
            'daftarPaket' => Paket::orderBy('urutan')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.paket.form', [
            'paket' => new Paket(),
            'urutanBaru' => (int) Paket::max('urutan') + 1,
        ]);
    }

    public function store(PaketRequest $request): RedirectResponse
    {
        $data = $this->dataDariRequest($request);

        $data['kode'] = $this->buatKode($data['nama']);
        $data['aktif'] = true;
        $data['urutan'] ??= (int) Paket::max('urutan') + 1;

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->simpanFoto($request);
        }

        $paket = Paket::create($data);

        return redirect()->route('admin.paket.index')
            ->with('sukses', "Paket {$paket->nama} ditambahkan.");
    }

    public function edit(Paket $paket): View
    {
        return view('admin.paket.form', [
            'paket' => $paket,
            'urutanBaru' => $paket->urutan,
        ]);
    }

    public function update(PaketRequest $request, Paket $paket): RedirectResponse
    {
        // `kode` tidak ikut diubah: kode dipakai di tautan /pesan?paket=kode
        $data = $this->dataDariRequest($request);
        $data['urutan'] ??= $paket->urutan;

        if ($request->hasFile('foto')) {
            $this->hapusFotoUnggahan($paket);
            $data['foto'] = $this->simpanFoto($request);
        }

        $paket->update($data);

        return redirect()->route('admin.paket.index')
            ->with('sukses', "Paket {$paket->nama} disimpan.");
    }

    /** Aktifkan atau nonaktifkan paket. */
    public function aktif(Paket $paket): RedirectResponse
    {
        $paket->update(['aktif' => ! $paket->aktif]);

        if ($paket->aktif) {
            return back()->with('sukses', "Paket {$paket->nama} diaktifkan dan tampil lagi di beranda.");
        }

        // Peringatan khusus kalau tidak ada paket aktif tersisa
        if (! Paket::where('aktif', true)->exists()) {
            return back()->with('peringatan', "Paket {$paket->nama} dinonaktifkan. Sekarang tidak ada paket aktif, jadi pelanggan belum bisa memesan.");
        }

        return back()->with('sukses', "Paket {$paket->nama} dinonaktifkan. Paket tidak tampil di beranda dan form pesanan.");
    }

    /**
     * Data form yang siap disimpan ke tabel: tanpa file foto, dan `isi` berupa daftar.
     *
     * @return array<string, mixed>
     */
    private function dataDariRequest(PaketRequest $request): array
    {
        $data = $request->validated();
        unset($data['foto']);

        // Satu baris = satu bahan. Baris kosong dibuang.
        $data['isi'] = collect(preg_split('/\R/u', (string) $data['isi']))
            ->map(fn ($baris) => trim($baris))
            ->filter()
            ->values()
            ->all();

        return $data;
    }

    /** Kode unik dari nama, misalnya "Paket Hemat" menjadi "paket-hemat" (atau "paket-hemat-2"). */
    private function buatKode(string $nama): string
    {
        $dasar = Str::limit(Str::slug($nama), 50, '') ?: 'paket';
        $kode = $dasar;

        for ($i = 2; Paket::where('kode', $kode)->exists(); $i++) {
            $kode = "{$dasar}-{$i}";
        }

        return $kode;
    }

    /** Simpan foto unggahan ke disk "public" dengan nama acak. Mengembalikan path, mis. "paket/abc.jpg". */
    private function simpanFoto(PaketRequest $request): string
    {
        return $request->file('foto')->store('paket', 'public');
    }

    /**
     * Hapus foto lama kalau berasal dari unggahan admin.
     * Foto bawaan Tahap 1 (public/images/...) tidak pernah dihapus.
     */
    private function hapusFotoUnggahan(Paket $paket): void
    {
        if (filled($paket->foto) && ! str_starts_with($paket->foto, 'images/')) {
            Storage::disk('public')->delete($paket->foto);
        }
    }
}
