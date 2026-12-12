<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\BahanBaku;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminHppTest extends TestCase
{
    use RefreshDatabase;

    private function masukSebagaiAdmin(): void
    {
        $this->actingAs(Admin::forceCreate([
            'nama' => 'Admin Tes',
            'username' => 'admintes',
            'password' => bcrypt('rahasia12345'),
        ]), 'admin');
    }

    private function buatProduk(string $nama = 'Roti contoh'): Produk
    {
        return Produk::create([
            'nama_produk' => $nama, 'kategori' => 'Roti', 'harga_jual' => 16500,
            'satuan' => 'Pcs', 'min_order' => 1, 'status' => Produk::STATUS_AKTIF,
        ]);
    }

    private function buatBahan(string $nama, float $kemasan, float $harga, string $satuan = 'gram', bool $perkiraan = false): BahanBaku
    {
        BahanBaku::forceCreate([
            'nama_bahan' => $nama, 'satuan' => $satuan, 'jumlah' => $kemasan,
            'harga_bahan' => $harga, 'harga_estimasi' => $perkiraan,
        ]);

        return BahanBaku::where('nama_bahan', $nama)->firstOrFail();
    }

    private function pakai(Produk $produk, BahanBaku $bahan, float $jumlah): void
    {
        DB::table('komposisi_produk')->insert([
            'id_produk' => $produk->id_produk,
            'id_bahan' => $bahan->id_bahan,
            'jumlah_pakai' => $jumlah,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Contoh dari rencana proyek: tepung 250 g, gula 40 g, mentega 50 g, telur 1 butir = Rp 11.680. */
    private function produkContoh(bool $tepungPerkiraan = false): Produk
    {
        $roti = $this->buatProduk();
        $this->pakai($roti, $this->buatBahan('Tepung', 1000, 14000, 'gram', $tepungPerkiraan), 250);
        $this->pakai($roti, $this->buatBahan('Gula', 1000, 17000), 40);
        $this->pakai($roti, $this->buatBahan('Mentega', 200, 20000), 50);
        $this->pakai($roti, $this->buatBahan('Telur', 10, 25000, 'butir'), 1);

        return $roti;
    }

    public function test_tamu_dialihkan_ke_halaman_login(): void
    {
        $roti = $this->produkContoh();

        $this->get('/admin/hpp')->assertRedirect(route('admin.login'));
        $this->get("/admin/hpp/{$roti->id_produk}")->assertRedirect(route('admin.login'));
        $this->post("/admin/hpp/{$roti->id_produk}/hitung")->assertRedirect(route('admin.login'));

        $this->assertNull($roti->fresh()->hpp);
    }

    public function test_daftar_menampilkan_status_semua_produk(): void
    {
        $this->masukSebagaiAdmin();
        $this->produkContoh();
        $this->buatProduk('Kue kosong');

        $this->get('/admin/hpp')
            ->assertOk()
            ->assertSee('Roti contoh')
            ->assertSee('Rp 11.680')
            ->assertSee('Belum disimpan')
            ->assertSee('Kue kosong')
            ->assertSee('Belum ada komposisi');
    }

    public function test_rincian_sesuai_contoh_di_rencana(): void
    {
        $this->masukSebagaiAdmin();
        $roti = $this->produkContoh();

        $this->get("/admin/hpp/{$roti->id_produk}")
            ->assertOk()
            ->assertSee('Rp 3.500')
            ->assertSee('Rp 680')
            ->assertSee('Rp 5.000')
            ->assertSee('Rp 2.500')
            ->assertSee('Rp 11.680');
    }

    public function test_produk_tanpa_komposisi_belum_bisa_dihitung_bukan_nol(): void
    {
        $this->masukSebagaiAdmin();
        $kosong = $this->buatProduk('Kue kosong');

        $this->get("/admin/hpp/{$kosong->id_produk}")
            ->assertOk()
            ->assertSee('HPP belum bisa dihitung')
            ->assertDontSee('Hitung ulang dan simpan HPP');

        $this->post("/admin/hpp/{$kosong->id_produk}/hitung")->assertSessionHasErrors('hpp');
        $this->assertNull($kosong->fresh()->hpp);
    }

    public function test_hitung_menyimpan_hpp_ke_produk(): void
    {
        $this->masukSebagaiAdmin();
        $roti = $this->produkContoh();

        $this->post("/admin/hpp/{$roti->id_produk}/hitung")
            ->assertRedirect(route('admin.hpp.show', $roti->id_produk))
            ->assertSessionHas('status');

        $this->assertSame(11680.0, (float) $roti->fresh()->hpp);

        $this->get("/admin/hpp/{$roti->id_produk}")->assertSee('Terkini');
    }

    public function test_hpp_usang_kalau_harga_bahan_berubah_dan_terkini_setelah_hitung_ulang(): void
    {
        $this->masukSebagaiAdmin();
        $roti = $this->produkContoh();
        $this->post("/admin/hpp/{$roti->id_produk}/hitung");

        BahanBaku::where('nama_bahan', 'Tepung')->update(['harga_bahan' => 28000]);   // 28/g x 250 g = 7.000

        $this->get("/admin/hpp/{$roti->id_produk}")->assertSee('Usang')->assertSee('Rp 15.180');
        $this->get('/admin/hpp')->assertSee('Usang');

        $this->post("/admin/hpp/{$roti->id_produk}/hitung");

        $this->assertSame(15180.0, (float) $roti->fresh()->hpp);
        $this->get("/admin/hpp/{$roti->id_produk}")->assertSee('Terkini');
    }

    public function test_peringatan_masih_perkiraan_hanya_kalau_ada_bahan_perkiraan(): void
    {
        $this->masukSebagaiAdmin();
        $roti = $this->produkContoh(tepungPerkiraan: true);

        $this->get("/admin/hpp/{$roti->id_produk}")
            ->assertOk()
            ->assertSee('HPP masih perkiraan')
            ->assertSee('1 bahan memakai harga');

        BahanBaku::where('nama_bahan', 'Tepung')->update(['harga_estimasi' => false]);

        $this->get("/admin/hpp/{$roti->id_produk}")->assertDontSee('HPP masih perkiraan');
    }

    public function test_bahan_dengan_jumlah_kemasan_nol_tidak_menghasilkan_angka_yang_menyesatkan(): void
    {
        $this->masukSebagaiAdmin();
        $roti = $this->produkContoh();
        $this->pakai($roti, $this->buatBahan('Bahan aneh', 0, 1000), 10);

        $this->get("/admin/hpp/{$roti->id_produk}")
            ->assertOk()
            ->assertSee('Data bahan tidak valid')
            ->assertSee('Bahan aneh')
            ->assertDontSee('Hitung ulang dan simpan HPP');

        $this->post("/admin/hpp/{$roti->id_produk}/hitung")->assertSessionHasErrors('hpp');
        $this->assertNull($roti->fresh()->hpp);
    }

    public function test_produk_tidak_dikenal_menghasilkan_404(): void
    {
        $this->masukSebagaiAdmin();

        $this->get('/admin/hpp/9999')->assertNotFound();
        $this->post('/admin/hpp/9999/hitung')->assertNotFound();
    }
}
