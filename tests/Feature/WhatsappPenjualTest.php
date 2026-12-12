<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsappPenjualTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_halaman_pesan_memakai_nomor_whatsapp_dari_config(): void
    {
        config(['toko.whatsapp' => '6281234567890']);

        $this->get(route('pesan'))
            ->assertOk()
            ->assertSee('https://wa.me/6281234567890');
    }

    public function test_halaman_pesan_tidak_error_kalau_nomor_belum_diisi(): void
    {
        config(['toko.whatsapp' => '']);

        $this->get(route('pesan'))->assertOk();
    }
}
