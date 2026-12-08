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
}
