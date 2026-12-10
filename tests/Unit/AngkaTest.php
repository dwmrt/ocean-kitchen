<?php

namespace Tests\Unit;

use App\Support\Angka;
use PHPUnit\Framework\TestCase;

class AngkaTest extends TestCase
{
    public function test_desimal_membuang_nol_di_belakang_koma(): void
    {
        $this->assertSame('14.000', Angka::desimal(14000, 2));
        $this->assertSame('14.000', Angka::desimal('14000.00', 2));
        $this->assertSame('1.000', Angka::desimal('1000.000', 3));
        $this->assertSame('2,5', Angka::desimal(2.5, 3));
        $this->assertSame('14,5', Angka::desimal(14.5, 2));
        $this->assertSame('0', Angka::desimal(0, 3));
        $this->assertSame('0', Angka::desimal(null, 2));
    }

    public function test_tanpa_desimal_ribuan_tidak_ikut_terpotong(): void
    {
        $this->assertSame('1.000', Angka::desimal(1000));
        $this->assertSame('100', Angka::desimal(100));
    }

    public function test_rupiah(): void
    {
        $this->assertSame('Rp 16.500', Angka::rupiah(16500));
        $this->assertSame('Rp 0', Angka::rupiah(0));
    }
}
