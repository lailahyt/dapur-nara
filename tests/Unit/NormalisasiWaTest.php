<?php

namespace Tests\Unit;

use App\Support\Katering;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NormalisasiWaTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function nomorValid(): array
    {
        return [
            'awalan 08' => ['081234567890', '6281234567890'],
            'dengan tanda hubung' => ['0812-3456-7890', '6281234567890'],
            'awalan 62' => ['6281234567890', '6281234567890'],
            'awalan +62 dan spasi' => ['+62 812 3456 7890', '6281234567890'],
            'dengan kurung dan spasi di tepi' => ['  (0812) 3456 7890 ', '6281234567890'],
            'nomor pendek' => ['0812345678', '62812345678'],
        ];
    }

    #[DataProvider('nomorValid')]
    public function test_nomor_valid_diubah_ke_bentuk_baku(string $ketik, string $hasil): void
    {
        $this->assertSame($hasil, Katering::normalisasiWa($ketik));
    }

    /** @return array<string, array{string}> */
    public static function nomorTidakValid(): array
    {
        return [
            'kosong' => [''],
            'huruf' => ['abc'],
            'huruf di tengah angka' => ['0812 3456 78a0'],
            'terlalu pendek' => ['08123'],
            'terlalu panjang' => ['0812345678901234'],
            'bukan seluler (telepon rumah)' => ['0511 123456'],
            'tanpa awalan 0 atau 62' => ['81234567890'],
            'tanda plus di tengah' => ['0812+34567890'],
        ];
    }

    #[DataProvider('nomorTidakValid')]
    public function test_nomor_tidak_valid_ditolak(string $ketik): void
    {
        $this->assertNull(Katering::normalisasiWa($ketik));
    }
}
