<?php

namespace Tests\Feature;

use App\Models\PeriodePo;
use App\Models\Produk;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BerandaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-12-02 10:00:00'));
    }

    private function bukaPo(): PeriodePo
    {
        return PeriodePo::create([
            'nama_periode' => 'PO Tes',
            'tanggal_buka' => '2026-12-01',
            'tanggal_tutup' => '2026-12-05',
            'tanggal_terima' => '2026-12-10',
            'status' => PeriodePo::STATUS_AKTIF,
        ]);
    }

    private function buatProduk(string $nama, string $kategori, array $ubah = []): Produk
    {
        return Produk::create(array_merge([
            'nama_produk' => $nama, 'kategori' => $kategori, 'harga_jual' => 65000,
            'satuan' => 'Loyang', 'min_order' => 1, 'status' => Produk::STATUS_AKTIF,
        ], $ubah));
    }

    public function test_beranda_menampilkan_produk_dan_kategori_dari_database(): void
    {
        $this->buatProduk('Classic brownies', 'Brownies');
        $this->buatProduk('Donat toping', 'Donat');

        $this->get('/')
            ->assertOk()
            ->assertSee('Classic brownies')
            ->assertSee('Donat toping')
            ->assertSee('Rp 65.000')
            ->assertDontSee('Donuts');   // kategori bahasa Inggris dari data dummy lama
    }

    public function test_produk_nonaktif_tidak_tampil_di_beranda(): void
    {
        $this->buatProduk('Produk aktif', 'Donat');
        $this->buatProduk('Produk tersembunyi', 'Donat', ['status' => Produk::STATUS_NONAKTIF]);

        $this->get('/')->assertSee('Produk aktif')->assertDontSee('Produk tersembunyi');
    }

    public function test_beranda_dan_katalog_menampilkan_produk_yang_sama(): void
    {
        $this->buatProduk('Classic brownies', 'Brownies');
        $this->buatProduk('Donat toping', 'Donat');

        foreach (['/', '/katalog'] as $alamat) {
            $this->get($alamat)->assertOk()->assertSee('Classic brownies')->assertSee('Donat toping');
        }
    }

    public function test_tombol_pesan_aktif_saat_po_dibuka(): void
    {
        $this->bukaPo();
        $donat = $this->buatProduk('Donat toping', 'Donat', ['min_order' => 6]);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-id="'.$donat->id_produk.'"', false)
            ->assertSee('data-min="6"', false)
            ->assertDontSee('PO ditutup');
    }

    public function test_tombol_pesan_nonaktif_saat_po_tutup(): void
    {
        $this->buatProduk('Donat toping', 'Donat');   // tidak ada periode PO

        $this->get('/')
            ->assertOk()
            ->assertSee('PO ditutup')
            ->assertDontSee('data-id="', false);
    }

    public function test_filter_kategori_di_beranda(): void
    {
        $this->buatProduk('Classic brownies', 'Brownies');
        $this->buatProduk('Donat toping', 'Donat');

        $this->get('/?kategori=Donat')
            ->assertOk()
            ->assertSee('Donat toping')
            ->assertDontSee('Classic brownies');

        // kategori tidak dikenal atau bukan teks dianggap "Semua", bukan error
        $this->get('/?kategori=Ngawur')->assertOk()->assertSee('Classic brownies')->assertSee('Donat toping');
        $this->get('/?kategori[]=Donat')->assertOk()->assertSee('Classic brownies');
    }

    public function test_foto_produk_dari_database_dipakai(): void
    {
        $this->buatProduk('Classic brownies', 'Brownies', ['foto' => 'produk/kue.jpg']);

        $this->get('/')->assertOk()->assertSee('storage/produk/kue.jpg', false);
    }
}
