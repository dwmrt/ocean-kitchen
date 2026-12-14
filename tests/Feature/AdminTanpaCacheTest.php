<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTanpaCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_halaman_admin_tidak_boleh_disimpan_cache_browser(): void
    {
        $this->actingAs(Admin::forceCreate([
            'nama' => 'Admin Tes',
            'username' => 'admintes',
            'password' => bcrypt('rahasia12345'),
        ]), 'admin');

        $alamat = [
            '/admin', '/admin/pesanan', '/admin/produk', '/admin/periode-po',
            '/admin/bahan-baku', '/admin/hpp', '/admin/laporan',
        ];

        foreach ($alamat as $a) {
            $respons = $this->get($a)->assertOk();

            $this->assertStringContainsString('no-store', (string) $respons->headers->get('Cache-Control'), $a);
        }
    }

    public function test_halaman_publik_tidak_ikut_dilarang_cache(): void
    {
        $respons = $this->get('/katalog')->assertOk();

        $this->assertStringNotContainsString('no-store', (string) $respons->headers->get('Cache-Control'));
    }
}
