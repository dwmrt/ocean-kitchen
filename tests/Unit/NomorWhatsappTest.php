<?php

namespace Tests\Unit;

use App\Support\NomorWhatsapp;
use PHPUnit\Framework\TestCase;

class NomorWhatsappTest extends TestCase
{
    public function test_berbagai_format_nomor_menjadi_format_internasional(): void
    {
        $this->assertSame('https://wa.me/6281234567890', NomorWhatsapp::tautan('081234567890'));
        $this->assertSame('https://wa.me/6281234567890', NomorWhatsapp::tautan('+62 812-3456-7890'));
        $this->assertSame('https://wa.me/6281234567890', NomorWhatsapp::tautan('6281234567890'));
        $this->assertSame('https://wa.me/6281234567890', NomorWhatsapp::tautan('81234567890'));
    }

    public function test_teks_tampilan_dan_tautan_berasal_dari_nomor_yang_sama(): void
    {
        foreach (['081234567890', '+62 812-3456-7890', '6281234567890', '81234567890'] as $format) {
            $this->assertSame('+62 812-3456-7890', NomorWhatsapp::tampil($format));
            $this->assertSame('https://wa.me/6281234567890', NomorWhatsapp::tautan($format));
        }
    }

    public function test_nomor_kosong_atau_pendek_tidak_error(): void
    {
        $this->assertSame('', NomorWhatsapp::tampil(''));
        $this->assertSame('https://wa.me/', NomorWhatsapp::tautan(''));
        $this->assertSame('+6281234', NomorWhatsapp::tampil('6281234'));
    }
}
