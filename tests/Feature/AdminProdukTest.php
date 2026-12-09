<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProdukTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');   // disk tempat foto produk disimpan
    }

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
            'nama_produk' => 'Classic brownies',
            'kategori' => 'Brownies',
            'deskripsi' => 'Brownies cokelat panggang.',
            'harga_jual' => '65000',
            'satuan' => 'Loyang',
            'ukuran' => '16cm',
            'min_order' => '1',
            'lama_pengerjaan' => '2 Jam',
            'daya_tahan' => '3 hari',
            'status' => 'aktif',
        ], $ubah);
    }

    private function buatProduk(array $ubah = []): Produk
    {
        return Produk::create(array_merge([
            'nama_produk' => 'Donat toping',
            'kategori' => 'Donat',
            'harga_jual' => 5000,
            'satuan' => 'Pcs',
            'min_order' => 6,
            'status' => Produk::STATUS_AKTIF,
        ], $ubah));
    }

    public function test_tamu_dialihkan_ke_halaman_login(): void
    {
        $this->get('/admin/produk')->assertRedirect(route('admin.login'));
        $this->get('/admin/produk/buat')->assertRedirect(route('admin.login'));
        $this->post('/admin/produk', $this->data())->assertRedirect(route('admin.login'));

        $this->assertDatabaseCount('produk', 0);
    }

    public function test_admin_melihat_daftar_dan_form(): void
    {
        $this->masukSebagaiAdmin();
        $produk = $this->buatProduk();
        $this->buatProduk(['nama_produk' => 'Bomboloni', 'status' => Produk::STATUS_NONAKTIF]);

        $this->get('/admin/produk')
            ->assertOk()
            ->assertSee('Donat toping')
            ->assertSee('Bomboloni')
            ->assertSee('Nonaktif');

        $this->get('/admin/produk/buat')->assertOk()->assertSee('Tambah produk');
        $this->get("/admin/produk/{$produk->id_produk}/ubah")->assertOk()->assertSee('Donat toping');
    }

    public function test_tambah_produk_tanpa_foto(): void
    {
        $this->masukSebagaiAdmin();

        $this->post('/admin/produk', $this->data())
            ->assertRedirect(route('admin.produk.index'))
            ->assertSessionHas('status');

        $produk = Produk::firstOrFail();
        $this->assertSame('Classic brownies', $produk->nama_produk);
        $this->assertSame(65000, (int) $produk->harga_jual);
        $this->assertSame('aktif', $produk->status);
        $this->assertNull($produk->foto);
        $this->assertNull($produk->hpp);
    }

    public function test_tambah_produk_dengan_foto(): void
    {
        $this->masukSebagaiAdmin();

        $this->post('/admin/produk', $this->data(['foto' => UploadedFile::fake()->image('kue.jpg', 400, 400)]))
            ->assertSessionHasNoErrors();

        $produk = Produk::firstOrFail();
        $this->assertStringStartsWith('produk/', $produk->foto);
        Storage::disk('public')->assertExists($produk->foto);
    }

    public function test_isian_dan_foto_divalidasi(): void
    {
        $this->masukSebagaiAdmin();

        $kasus = [
            ['nama_produk', ['nama_produk' => '']],
            ['kategori', ['kategori' => '']],
            ['satuan', ['satuan' => '']],
            ['harga_jual', ['harga_jual' => '0']],
            ['harga_jual', ['harga_jual' => 'abc']],
            ['harga_jual', ['harga_jual' => '65000.5']],
            ['min_order', ['min_order' => '0']],
            ['status', ['status' => 'ngawur']],
            ['foto', ['foto' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf')]],
            ['foto', ['foto' => UploadedFile::fake()->image('besar.jpg')->size(3000)]],
        ];

        foreach ($kasus as [$kolom, $ubah]) {
            $this->post('/admin/produk', $this->data($ubah))->assertSessionHasErrors($kolom);
        }

        $this->assertDatabaseCount('produk', 0);
    }

    public function test_ubah_produk_dan_nonaktifkan_tanpa_menyentuh_hpp(): void
    {
        $this->masukSebagaiAdmin();
        $produk = $this->buatProduk(['hpp' => 5000]);

        $this->put("/admin/produk/{$produk->id_produk}", $this->data([
            'nama_produk' => 'Donat toping cokelat',
            'harga_jual' => '6000',
            'status' => 'nonaktif',
            'hpp' => '1',   // tidak boleh bisa diisi lewat form
        ]))->assertRedirect(route('admin.produk.index'))->assertSessionHas('status');

        $produk->refresh();
        $this->assertSame('Donat toping cokelat', $produk->nama_produk);
        $this->assertSame(6000, (int) $produk->harga_jual);
        $this->assertSame('nonaktif', $produk->status);
        $this->assertSame(5000, (int) $produk->hpp);
    }

    public function test_ganti_foto_menghapus_foto_lama_dan_tanpa_foto_tidak_mengubahnya(): void
    {
        $this->masukSebagaiAdmin();
        Storage::disk('public')->put('produk/lama.jpg', 'isi');
        $produk = $this->buatProduk(['foto' => 'produk/lama.jpg']);

        $this->put("/admin/produk/{$produk->id_produk}", $this->data())->assertSessionHasNoErrors();
        $this->assertSame('produk/lama.jpg', $produk->fresh()->foto);
        Storage::disk('public')->assertExists('produk/lama.jpg');

        $this->put("/admin/produk/{$produk->id_produk}", $this->data(['foto' => UploadedFile::fake()->image('baru.png')]))
            ->assertSessionHasNoErrors();

        $baru = $produk->fresh()->foto;
        $this->assertNotSame('produk/lama.jpg', $baru);
        Storage::disk('public')->assertMissing('produk/lama.jpg');
        Storage::disk('public')->assertExists($baru);
    }

    public function test_foto_lama_tidak_dihapus_kalau_dipakai_produk_lain(): void
    {
        $this->masukSebagaiAdmin();
        Storage::disk('public')->put('produk/bersama.jpg', 'isi');
        $a = $this->buatProduk(['foto' => 'produk/bersama.jpg']);
        $this->buatProduk(['nama_produk' => 'Bomboloni', 'foto' => 'produk/bersama.jpg']);

        $this->put("/admin/produk/{$a->id_produk}", $this->data(['foto' => UploadedFile::fake()->image('baru.jpg')]))
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertExists('produk/bersama.jpg');
    }

    public function test_produk_tidak_dikenal_menghasilkan_404(): void
    {
        $this->masukSebagaiAdmin();

        $this->get('/admin/produk/9999/ubah')->assertNotFound();
        $this->put('/admin/produk/9999', $this->data())->assertNotFound();
    }
}
