<?php

namespace Tests\Feature;

use App\Models\PeriodePo;
use App\Models\Pesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HalamanBayarTanpaBatasBayarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function buatPesanan(array $ubah = []): Pesanan
    {
        $po = PeriodePo::create([
            'nama_periode' => 'PO Tes',
            'tanggal_buka' => '2026-12-01',
            'tanggal_tutup' => '2026-12-05',
            'tanggal_terima' => '2026-12-10',
            'status' => PeriodePo::STATUS_AKTIF,
        ]);

        return Pesanan::create(array_merge([
            'kode_pesanan' => 'OK-TEST9999',
            'id_po' => $po->id_po,
            'nama_pelanggan' => 'Sinta Dewi',
            'no_hp' => '081234567890',
            'metode_terima' => Pesanan::METODE_AMBIL,
            'jadwal_terima' => '2026-12-10 14:00:00',
            'ongkir' => 0,
            'total_bayar' => 130000,
            'metode_bayar' => Pesanan::METODE_BAYAR_NON_TUNAI,
            'batas_bayar' => null,
            'status_bayar' => Pesanan::BAYAR_BELUM,
            'status_pesanan' => Pesanan::PESANAN_BARU,
        ], $ubah));
    }

    public function test_halaman_bayar_non_tunai_tidak_crash_kalau_batas_bayar_kosong(): void
    {
        $this->buatPesanan();

        $this->get('/pesanan/OK-TEST9999/bayar')->assertOk();
    }

    public function test_halaman_bayar_cod_tidak_crash_tanpa_batas_bayar(): void
    {
        $this->buatPesanan(['metode_bayar' => Pesanan::METODE_BAYAR_COD]);

        $this->get('/pesanan/OK-TEST9999/bayar')->assertOk();
    }
}
