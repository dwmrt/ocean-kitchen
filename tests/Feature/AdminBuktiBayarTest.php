<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\PeriodePo;
use App\Models\Pesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminBuktiBayarTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');   // disk privat tempat bukti disimpan
    }

    private function masukSebagaiAdmin(): void
    {
        $admin = Admin::forceCreate([
            'nama' => 'Admin Tes',
            'username' => 'admintes',
            'password' => bcrypt('rahasia12345'),
        ]);

        $this->actingAs($admin, 'admin');
    }

    private function buatPesanan(array $ubah = []): Pesanan
    {
        $po = PeriodePo::create([
            'nama_periode' => 'PO Tes',
            'tanggal_buka' => '2026-11-17',
            'tanggal_tutup' => '2026-11-22',
            'tanggal_terima' => '2026-11-27',
            'status' => PeriodePo::STATUS_AKTIF,
        ]);

        return Pesanan::create(array_merge([
            'kode_pesanan' => 'OK-TES00001',
            'id_po' => $po->id_po,
            'nama_pelanggan' => 'Budi Santoso',
            'no_hp' => '081234567890',
            'metode_terima' => Pesanan::METODE_AMBIL,
            'jadwal_terima' => '2026-11-27 14:00:00',
            'ongkir' => 0,
            'total_bayar' => 130000,
            'metode_bayar' => Pesanan::METODE_BAYAR_NON_TUNAI,
            'status_bayar' => Pesanan::BAYAR_MENUNGGU,
            'status_pesanan' => Pesanan::PESANAN_BARU,
        ], $ubah));
    }

    public function test_tamu_tidak_bisa_melihat_bukti(): void
    {
        Storage::disk('local')->put('bukti/tes.png', base64_decode(self::PNG));
        $this->buatPesanan(['bukti_bayar' => 'bukti/tes.png']);

        $this->get('/admin/pesanan/OK-TES00001/bukti')->assertRedirect(route('admin.login'));
    }

    public function test_admin_melihat_bukti_dari_disk_privat(): void
    {
        $this->masukSebagaiAdmin();
        Storage::disk('local')->put('bukti/tes.png', base64_decode(self::PNG));
        $this->buatPesanan(['bukti_bayar' => 'bukti/tes.png']);

        $respons = $this->get('/admin/pesanan/OK-TES00001/bukti');

        $respons->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $respons->headers->get('Cache-Control'));
        $this->assertSame(base64_decode(self::PNG), $respons->streamedContent());
    }

    public function test_pesanan_tanpa_bukti_menghasilkan_404(): void
    {
        $this->masukSebagaiAdmin();
        $this->buatPesanan(['bukti_bayar' => null]);

        $this->get('/admin/pesanan/OK-TES00001/bukti')->assertNotFound();
    }

    public function test_berkas_bukti_yang_hilang_menghasilkan_404(): void
    {
        $this->masukSebagaiAdmin();
        $this->buatPesanan(['bukti_bayar' => 'bukti/tidak-ada.png']);

        $this->get('/admin/pesanan/OK-TES00001/bukti')->assertNotFound();
    }

    public function test_kode_pesanan_tidak_dikenal_menghasilkan_404(): void
    {
        $this->masukSebagaiAdmin();

        $this->get('/admin/pesanan/OK-TIDAKADA/bukti')->assertNotFound();
    }

    public function test_detail_pesanan_menampilkan_bukti_kalau_ada(): void
    {
        $this->masukSebagaiAdmin();
        $this->buatPesanan(['bukti_bayar' => 'bukti/tes.png']);

        $this->get('/admin/pesanan/OK-TES00001')
            ->assertOk()
            ->assertSee(route('admin.pesanan.bukti', 'OK-TES00001'))
            ->assertDontSee('bukti/tes.png');   // path di disk tidak boleh bocor ke halaman
    }

    public function test_detail_pesanan_tanpa_bukti_tidak_punya_tautan_bukti(): void
    {
        $this->masukSebagaiAdmin();
        $this->buatPesanan(['bukti_bayar' => null]);

        $this->get('/admin/pesanan/OK-TES00001')
            ->assertOk()
            ->assertSee('Belum ada')
            ->assertDontSee('/bukti');
    }
}
