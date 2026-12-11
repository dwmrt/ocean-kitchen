<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\BahanBaku;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminBahanBakuTest extends TestCase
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

    private function data(array $ubah = []): array
    {
        return array_merge([
            'nama_bahan' => 'Tepung terigu',
            'satuan' => 'gram',
            'jumlah' => '1000',
            'harga_bahan' => '14000',
            'harga_estimasi' => '1',
        ], $ubah);
    }

    private function buatBahan(array $ubah = []): BahanBaku
    {
        $data = array_merge([
            'nama_bahan' => 'Gula pasir', 'satuan' => 'gram', 'jumlah' => 1000,
            'harga_bahan' => 17000, 'harga_estimasi' => false,
        ], $ubah);

        BahanBaku::forceCreate($data);

        return BahanBaku::where('nama_bahan', $data['nama_bahan'])->firstOrFail();
    }

    private function pakaiDiKomposisi(BahanBaku $bahan): void
    {
        $produk = Produk::create([
            'nama_produk' => 'Donat toping', 'kategori' => 'Donat', 'harga_jual' => 5000,
            'satuan' => 'Pcs', 'min_order' => 6, 'status' => Produk::STATUS_AKTIF,
        ]);

        DB::table('komposisi_produk')->insert([
            'id_produk' => $produk->id_produk,
            'id_bahan' => $bahan->id_bahan,
            'jumlah_pakai' => 40,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_tamu_dialihkan_ke_halaman_login(): void
    {
        $this->get('/admin/bahan-baku')->assertRedirect(route('admin.login'));
        $this->get('/admin/bahan-baku/buat')->assertRedirect(route('admin.login'));
        $this->post('/admin/bahan-baku', $this->data())->assertRedirect(route('admin.login'));

        $this->assertDatabaseCount('bahan_baku', 0);
    }

    public function test_admin_melihat_daftar_dan_form(): void
    {
        $this->masukSebagaiAdmin();
        $this->buatBahan(['nama_bahan' => 'Tepung terigu', 'harga_bahan' => 14000, 'harga_estimasi' => true]);
        $gula = $this->buatBahan();

        $this->get('/admin/bahan-baku')
            ->assertOk()
            ->assertSee('Tepung terigu')
            ->assertSee('Gula pasir')
            ->assertSee('Rp 14.000')
            ->assertSee('Rp 14 / gram')
            ->assertSee('1 dari 2 bahan masih perkiraan');

        $this->get('/admin/bahan-baku/buat')->assertOk()->assertSee('Tambah bahan baku');
        $this->get("/admin/bahan-baku/{$gula->id_bahan}/ubah")->assertOk()->assertSee('Gula pasir');
    }

    public function test_tambah_bahan_dan_satuan_disamakan(): void
    {
        $this->masukSebagaiAdmin();

        $this->post('/admin/bahan-baku', $this->data(['satuan' => '  Gram ']))
            ->assertRedirect(route('admin.bahan.index'))
            ->assertSessionHas('status');

        $bahan = BahanBaku::firstOrFail();
        $this->assertSame('Tepung terigu', $bahan->nama_bahan);
        $this->assertSame('gram', $bahan->satuan);
        $this->assertSame(1000.0, (float) $bahan->jumlah);
        $this->assertSame(14000.0, (float) $bahan->harga_bahan);
        $this->assertTrue((bool) $bahan->harga_estimasi);
    }

    public function test_penanda_perkiraan_mati_kalau_tidak_dicentang(): void
    {
        $this->masukSebagaiAdmin();

        $data = $this->data();
        unset($data['harga_estimasi']);
        $this->post('/admin/bahan-baku', $data)->assertSessionHasNoErrors();

        $this->assertFalse((bool) BahanBaku::firstOrFail()->harga_estimasi);
    }

    public function test_isian_divalidasi(): void
    {
        $this->masukSebagaiAdmin();
        $this->buatBahan(['nama_bahan' => 'Tepung terigu']);

        $kasus = [
            ['nama_bahan', ['nama_bahan' => '']],
            ['nama_bahan', ['nama_bahan' => 'Tepung terigu']],
            ['satuan', ['satuan' => '']],
            ['jumlah', ['jumlah' => '0']],
            ['jumlah', ['jumlah' => '-5']],
            ['jumlah', ['jumlah' => 'abc']],
            ['jumlah', ['jumlah' => '1.2345']],
            ['harga_bahan', ['harga_bahan' => '-1']],
            ['harga_bahan', ['harga_bahan' => 'abc']],
            ['harga_bahan', ['harga_bahan' => '100.999']],
            ['harga_estimasi', ['harga_estimasi' => 'mungkin']],
        ];

        foreach ($kasus as [$kolom, $ubah]) {
            $this->post('/admin/bahan-baku', $this->data($ubah))->assertSessionHasErrors($kolom);
        }

        $this->assertDatabaseCount('bahan_baku', 1);
    }

    public function test_harga_nol_diperbolehkan_untuk_bahan_gratis(): void
    {
        $this->masukSebagaiAdmin();

        $this->post('/admin/bahan-baku', $this->data(['nama_bahan' => 'Air', 'satuan' => 'ml', 'harga_bahan' => '0']))
            ->assertSessionHasNoErrors();

        $this->assertSame(0.0, (float) BahanBaku::where('nama_bahan', 'Air')->firstOrFail()->harga_bahan);
    }

    public function test_ubah_harga_dan_nama_sendiri_tidak_dianggap_duplikat(): void
    {
        $this->masukSebagaiAdmin();
        $bahan = $this->buatBahan(['nama_bahan' => 'Tepung terigu', 'harga_estimasi' => true]);

        $this->put("/admin/bahan-baku/{$bahan->id_bahan}", $this->data(['harga_bahan' => '15500']))
            ->assertRedirect(route('admin.bahan.index'))
            ->assertSessionHas('status');

        $bahan->refresh();
        $this->assertSame(15500.0, (float) $bahan->harga_bahan);
        $this->assertTrue((bool) $bahan->harga_estimasi);
    }

    public function test_ubah_menjadi_nama_bahan_lain_ditolak(): void
    {
        $this->masukSebagaiAdmin();
        $this->buatBahan(['nama_bahan' => 'Tepung terigu']);
        $gula = $this->buatBahan();

        $this->put("/admin/bahan-baku/{$gula->id_bahan}", $this->data())->assertSessionHasErrors('nama_bahan');

        $this->assertSame('Gula pasir', $gula->fresh()->nama_bahan);
    }

    public function test_hapus_hanya_bahan_yang_belum_dipakai_di_komposisi(): void
    {
        $this->masukSebagaiAdmin();
        $bebas = $this->buatBahan(['nama_bahan' => 'Vanili']);
        $terpakai = $this->buatBahan(['nama_bahan' => 'Tepung terigu']);
        $this->pakaiDiKomposisi($terpakai);

        $this->delete("/admin/bahan-baku/{$bebas->id_bahan}")->assertSessionHas('status');
        $this->assertDatabaseMissing('bahan_baku', ['id_bahan' => $bebas->id_bahan]);

        $this->delete("/admin/bahan-baku/{$terpakai->id_bahan}")->assertSessionHasErrors('bahan');
        $this->assertDatabaseHas('bahan_baku', ['id_bahan' => $terpakai->id_bahan]);
    }

    public function test_bahan_tidak_dikenal_menghasilkan_404(): void
    {
        $this->masukSebagaiAdmin();

        $this->get('/admin/bahan-baku/9999/ubah')->assertNotFound();
        $this->put('/admin/bahan-baku/9999', $this->data())->assertNotFound();
        $this->delete('/admin/bahan-baku/9999')->assertNotFound();
    }
}
