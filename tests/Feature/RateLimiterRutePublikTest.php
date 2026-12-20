<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tiap rute ber-throttle harus punya jatah sendiri. Tanpa prefix, semua middleware
 * "throttle:N,M" memakai satu kunci (alamat IP yang sama), sehingga klik tombol jumlah di halaman Pesan
 * menghabiskan jatah kirim pesanan.
 */
class RateLimiterRutePublikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_banyak_klik_hitung_total_tidak_menghabiskan_jatah_kirim_pesanan(): void
    {
        // Batas hitung-total 60 per menit, jadi 12 panggilan masih jauh di bawah batas.
        for ($i = 0; $i < 12; $i++) {
            $this->postJson('/api/hitung-total', []);
        }

        // Batas kirim pesanan 10 per menit. Isi kosong ditolak validasi (422), tetapi tidak boleh 429.
        $respons = $this->postJson('/pesan', []);

        $this->assertNotSame(429, $respons->getStatusCode(), 'Jatah kirim pesanan terpakai oleh rute lain.');
    }

    public function test_batas_kirim_pesanan_tetap_berlaku(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->assertNotSame(429, $this->postJson('/pesan', [])->getStatusCode(), "Percobaan ke-$i");
        }

        $this->assertSame(429, $this->postJson('/pesan', [])->getStatusCode());
    }

    public function test_percobaan_login_admin_tidak_berbagi_jatah_dengan_rute_publik(): void
    {
        // Batas halaman status 30 per menit, jadi 6 kunjungan jauh di bawah batas.
        for ($i = 0; $i < 6; $i++) {
            $this->get('/pesanan/OK-TIDAKADA');
        }

        // Batas login 5 per menit. Salah password harus dijawab biasa (kembali ke form), bukan 429.
        $respons = $this->post('/admin/login', ['username' => 'tidakada', 'password' => 'salah']);

        $this->assertNotSame(429, $respons->getStatusCode(), 'Jatah login terpakai oleh rute lain.');
    }
}
