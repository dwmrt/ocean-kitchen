<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\BahanBaku;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminKomposisiTest extends TestCase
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

    private function buatProduk(string $nama = 'Donat toping', array $ubah = []): Produk
    {
        return Produk::create(array_merge([
            'nama_produk' => $nama, 'kategori' => 'Donat', 'harga_jual' => 5000,
            'satuan' => 'Pcs', 'min_order' => 6, 'status' => Produk::STATUS_AKTIF,
        ], $ubah));
    }

    private function buatBahan(string $nama, string $satuan = 'gram'): BahanBaku
    {
        BahanBaku::forceCreate([
            'nama_bahan' => $nama, 'satuan' => $satuan, 'jumlah' => 1000,
            'harga_bahan' => 14000, 'harga_estimasi' => false,
        ]);

        return BahanBaku::where('nama_bahan', $nama)->firstOrFail();
    }

    /** Mengembalikan id_komposisi. */
    private function isi(Produk $produk, BahanBaku $bahan, float $jumlah = 40): int
    {
        return DB::table('komposisi_produk')->insertGetId([
            'id_produk' => $produk->id_produk,
            'id_bahan' => $bahan->id_bahan,
            'jumlah_pakai' => $jumlah,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_komposisi');
    }

    private function baris(Produk $produk)
    {
        return DB::table('komposisi_produk')->where('id_produk', $produk->id_produk);
    }

    public function test_tamu_dialihkan_ke_halaman_login(): void
    {
        $produk = $this->buatProduk();
        $bahan = $this->buatBahan('Tepung terigu');

        $this->get("/admin/produk/{$produk->id_produk}/komposisi")->assertRedirect(route('admin.login'));
        $this->post("/admin/produk/{$produk->id_produk}/komposisi", ['id_bahan' => $bahan->id_bahan, 'jumlah_pakai' => 40])
            ->assertRedirect(route('admin.login'));

        $this->assertSame(0, $this->baris($produk)->count());
    }

    public function test_halaman_menampilkan_komposisi_dan_hanya_bahan_yang_belum_dipakai(): void
    {
        $this->masukSebagaiAdmin();
        $produk = $this->buatProduk();
        $dipakai = $this->buatBahan('Tepung terigu');
        $belum = $this->buatBahan('Gula pasir');
        $this->isi($produk, $dipakai, 40);

        $this->get("/admin/produk/{$produk->id_produk}/komposisi")
            ->assertOk()
            ->assertSee('Donat toping')
            ->assertSee('Tepung terigu')
            ->assertSee('1 Pcs')
            ->assertSee('<option value="'.$belum->id_bahan.'">', false)
            ->assertDontSee('<option value="'.$dipakai->id_bahan.'">', false);
    }

    public function test_komposisi_kosong_menampilkan_keterangan(): void
    {
        $this->masukSebagaiAdmin();
        $produk = $this->buatProduk();

        $this->get("/admin/produk/{$produk->id_produk}/komposisi")
            ->assertOk()
            ->assertSee('HPP produk ini belum bisa dihitung');
    }

    public function test_tambah_bahan_ke_komposisi_tanpa_mengubah_hpp(): void
    {
        $this->masukSebagaiAdmin();
        $produk = $this->buatProduk('Donat toping', ['hpp' => 4500]);
        $bahan = $this->buatBahan('Tepung terigu');

        $this->post("/admin/produk/{$produk->id_produk}/komposisi", ['id_bahan' => $bahan->id_bahan, 'jumlah_pakai' => '40.5'])
            ->assertRedirect(route('admin.komposisi.index', $produk->id_produk))
            ->assertSessionHas('status');

        $baris = $this->baris($produk)->first();
        $this->assertSame($bahan->id_bahan, (int) $baris->id_bahan);
        $this->assertSame(40.5, (float) $baris->jumlah_pakai);
        $this->assertSame(4500, (int) $produk->fresh()->hpp);   // dihitung ulang lewat halaman HPP, bukan di sini
    }

    public function test_bahan_yang_sama_tidak_boleh_dua_kali(): void
    {
        $this->masukSebagaiAdmin();
        $produk = $this->buatProduk();
        $bahan = $this->buatBahan('Tepung terigu');
        $this->isi($produk, $bahan);

        $this->post("/admin/produk/{$produk->id_produk}/komposisi", ['id_bahan' => $bahan->id_bahan, 'jumlah_pakai' => 10])
            ->assertSessionHasErrors('id_bahan');

        $this->assertSame(1, $this->baris($produk)->count());
    }

    public function test_tambah_divalidasi(): void
    {
        $this->masukSebagaiAdmin();
        $produk = $this->buatProduk();
        $bahan = $this->buatBahan('Tepung terigu');

        $kasus = [
            ['id_bahan', ['id_bahan' => '', 'jumlah_pakai' => 10]],
            ['id_bahan', ['id_bahan' => 9999, 'jumlah_pakai' => 10]],
            ['id_bahan', ['id_bahan' => 'abc', 'jumlah_pakai' => 10]],
            ['jumlah_pakai', ['id_bahan' => $bahan->id_bahan, 'jumlah_pakai' => '']],
            ['jumlah_pakai', ['id_bahan' => $bahan->id_bahan, 'jumlah_pakai' => '0']],
            ['jumlah_pakai', ['id_bahan' => $bahan->id_bahan, 'jumlah_pakai' => '-5']],
            ['jumlah_pakai', ['id_bahan' => $bahan->id_bahan, 'jumlah_pakai' => 'abc']],
            ['jumlah_pakai', ['id_bahan' => $bahan->id_bahan, 'jumlah_pakai' => '1.2345']],
        ];

        foreach ($kasus as [$kolom, $data]) {
            $this->post("/admin/produk/{$produk->id_produk}/komposisi", $data)->assertSessionHasErrors($kolom);
        }

        $this->assertSame(0, $this->baris($produk)->count());
    }

    public function test_ubah_takaran(): void
    {
        $this->masukSebagaiAdmin();
        $produk = $this->buatProduk();
        $id = $this->isi($produk, $this->buatBahan('Tepung terigu'), 40);

        $this->put("/admin/produk/{$produk->id_produk}/komposisi/{$id}", ['jumlah_pakai' => '55'])
            ->assertRedirect(route('admin.komposisi.index', $produk->id_produk))
            ->assertSessionHas('status');
        $this->assertSame(55.0, (float) $this->baris($produk)->value('jumlah_pakai'));

        $this->put("/admin/produk/{$produk->id_produk}/komposisi/{$id}", ['jumlah_pakai' => '0'])
            ->assertSessionHasErrors('jumlah_pakai');
        $this->assertSame(55.0, (float) $this->baris($produk)->value('jumlah_pakai'));
    }

    public function test_hapus_baris_komposisi(): void
    {
        $this->masukSebagaiAdmin();
        $produk = $this->buatProduk();
        $id = $this->isi($produk, $this->buatBahan('Tepung terigu'));

        $this->delete("/admin/produk/{$produk->id_produk}/komposisi/{$id}")->assertSessionHas('status');

        $this->assertSame(0, $this->baris($produk)->count());
    }

    public function test_baris_milik_produk_lain_tidak_bisa_diubah_atau_dihapus(): void
    {
        $this->masukSebagaiAdmin();
        $a = $this->buatProduk('Donat toping');
        $b = $this->buatProduk('Bomboloni');
        $idMilikB = $this->isi($b, $this->buatBahan('Tepung terigu'), 40);

        $this->put("/admin/produk/{$a->id_produk}/komposisi/{$idMilikB}", ['jumlah_pakai' => 99])->assertNotFound();
        $this->delete("/admin/produk/{$a->id_produk}/komposisi/{$idMilikB}")->assertNotFound();

        $this->assertSame(40.0, (float) $this->baris($b)->value('jumlah_pakai'));
    }

    public function test_produk_atau_baris_tidak_dikenal_menghasilkan_404(): void
    {
        $this->masukSebagaiAdmin();
        $produk = $this->buatProduk();

        $this->get('/admin/produk/9999/komposisi')->assertNotFound();
        $this->put("/admin/produk/{$produk->id_produk}/komposisi/9999", ['jumlah_pakai' => 5])->assertNotFound();
        $this->delete("/admin/produk/{$produk->id_produk}/komposisi/abc")->assertNotFound();
    }
}
