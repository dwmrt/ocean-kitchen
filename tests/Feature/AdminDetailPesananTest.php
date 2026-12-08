<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\DetailPesanan;
use App\Models\PeriodePo;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDetailPesananTest extends TestCase
{
    use RefreshDatabase;

    private function masukSebagaiAdmin(): Admin
    {
        $admin = Admin::forceCreate([
            'nama' => 'Admin Tes',
            'username' => 'admintes',
            'password' => bcrypt('rahasia12345'),
        ]);

        $this->actingAs($admin, 'admin');

        return $admin;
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
            'metode_terima' => Pesanan::METODE_ANTAR,
            'alamat' => "Jl. Contoh No. 1\nKediri",
            'jadwal_terima' => '2026-11-27 14:00:00',
            'ongkir' => 10000,
            'total_bayar' => 140000,
            'metode_bayar' => Pesanan::METODE_BAYAR_NON_TUNAI,
            'status_bayar' => Pesanan::BAYAR_MENUNGGU,
            'status_pesanan' => Pesanan::PESANAN_BARU,
        ], $ubah));
    }

    public function test_tamu_dialihkan_ke_halaman_login(): void
    {
        $this->get('/admin/pesanan/OK-TES00001')->assertRedirect(route('admin.login'));
    }

    public function test_detail_menampilkan_data_item_dan_total(): void
    {
        $this->masukSebagaiAdmin();
        $pesanan = $this->buatPesanan();
        $brownies = Produk::create([
            'nama_produk' => 'Classic brownies', 'kategori' => 'Brownies', 'harga_jual' => 65000,
            'satuan' => 'Loyang', 'min_order' => 1, 'status' => Produk::STATUS_AKTIF,
        ]);
        DetailPesanan::create([
            'id_pesanan' => $pesanan->id_pesanan, 'id_produk' => $brownies->id_produk,
            'jumlah' => 2, 'harga_satuan' => 65000, 'subtotal' => 130000,
        ]);

        $this->get('/admin/pesanan/OK-TES00001')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Classic brownies')
            ->assertSee('Rp 65.000')
            ->assertSee('Rp 130.000')
            ->assertSee('Rp 10.000')
            ->assertSee('Rp 140.000')
            ->assertSee('Jl. Contoh No. 1')
            ->assertSee('Diantar')
            ->assertSee('Menunggu verifikasi')
            ->assertSee('https://wa.me/6281234567890');
    }

    public function test_detail_menampilkan_alasan_tolak_dan_alasan_batal(): void
    {
        $this->masukSebagaiAdmin();
        $this->buatPesanan([
            'status_bayar' => Pesanan::BAYAR_DITOLAK,
            'alasan_tolak' => 'Nominal tidak sesuai',
            'status_pesanan' => Pesanan::PESANAN_DIBATALKAN,
            'alasan_batal' => 'Pelanggan membatalkan',
        ]);

        $this->get('/admin/pesanan/OK-TES00001')
            ->assertOk()
            ->assertSee('Nominal tidak sesuai')
            ->assertSee('Pelanggan membatalkan');
    }

    public function test_detail_pesanan_cod_dan_ambil_di_rumah(): void
    {
        $this->masukSebagaiAdmin();
        $this->buatPesanan([
            'metode_bayar' => Pesanan::METODE_BAYAR_COD,
            'metode_terima' => Pesanan::METODE_AMBIL,
            'alamat' => null,
            'status_bayar' => Pesanan::BAYAR_BELUM,
            'ongkir' => 0,
        ]);

        $this->get('/admin/pesanan/OK-TES00001')
            ->assertOk()
            ->assertSee('COD (bayar di tempat)')
            ->assertSee('Ambil di rumah')
            ->assertDontSee('Alamat');
    }

    public function test_data_pelanggan_di_halaman_detail_di_escape(): void
    {
        $this->masukSebagaiAdmin();
        $this->buatPesanan(['nama_pelanggan' => '<b>x</b>']);

        $this->get('/admin/pesanan/OK-TES00001')
            ->assertSee('&lt;b&gt;x&lt;/b&gt;', false)
            ->assertDontSee('<b>x</b>', false);
    }

    public function test_kode_tidak_dikenal_menghasilkan_404(): void
    {
        $this->masukSebagaiAdmin();

        $this->get('/admin/pesanan/OK-TIDAKADA')->assertNotFound();
    }

    public function test_daftar_pesanan_memuat_tautan_ke_detail(): void
    {
        $this->masukSebagaiAdmin();
        $this->buatPesanan();

        $this->get('/admin/pesanan')->assertSee('/admin/pesanan/OK-TES00001');
    }
}
