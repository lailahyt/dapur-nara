<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BerandaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tombol_hero_pesan_sekarang_dan_tanya_via_whatsapp_berdampingan(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // Tombol utama menuju form pesanan
        $this->assertMatchesRegularExpression('/class="btn-pil"\s+href="[^"]*\/pesan"[^>]*>\s*Pesan Sekarang/', $html);

        // "Tanya via WhatsApp" di hero adalah tombol sekunder (bukan tautan kecil),
        // dan ada di dalam wadah yang sama dengan "Pesan Sekarang"
        $this->assertMatchesRegularExpression(
            '/class="hero-aksi reveal">.*?Pesan Sekarang.*?class="btn-sekunder"[^>]*wa\.me.*?Tanya via WhatsApp/s',
            $html
        );
    }
}
