<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\DetailPesanan;
use App\Models\PeriodePo;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Services\LaporanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLaporanTest extends TestCase
{
    use RefreshDatabase;

    private int $urut = 0;

    private function masukSebagaiAdmin(): void
    {
        $this->actingAs(Admin::forceCreate([
            'nama' => 'Admin Tes',
            'username' => 'admintes',
            'password' => bcrypt('rahasia12345'),
        ]), 'admin');
    }

    private function buatPo(string $nama = 'PO Tes'): PeriodePo
    {
        return PeriodePo::create([
            'nama_periode' => $nama,
            'tanggal_buka' => '2026-12-01',
            'tanggal_tutup' => '2026-12-05',
            'tanggal_terima' => '2026-12-10',
            'status' => PeriodePo::STATUS_AKTIF,
        ]);
    }

    /** Bawaan: pesanan non-tunai yang lunas dan belum dibatalkan (ikut dihitung). */
    private function buatPesanan(PeriodePo $po, array $ubah = []): Pesanan
    {
        $this->urut++;

        return Pesanan::create(array_merge([
            'kode_pesanan' => 'OK-TES'.str_pad((string) $this->urut, 5, '0', STR_PAD_LEFT),
            'id_po' => $po->id_po,
            'nama_pelanggan' => 'Pelanggan '.$this->urut,
            'no_hp' => '081234567890',
            'metode_terima' => Pesanan::METODE_AMBIL,
            'jadwal_terima' => '2026-12-10 14:00:00',
            'ongkir' => 0,
            'total_bayar' => 100000,
            'metode_bayar' => Pesanan::METODE_BAYAR_NON_TUNAI,
            'status_bayar' => Pesanan::BAYAR_LUNAS,
            'status_pesanan' => Pesanan::PESANAN_BARU,
        ], $ubah));
    }

    private function buatProduk(string $nama): Produk
    {
        return Produk::create([
            'nama_produk' => $nama, 'kategori' => 'Roti', 'harga_jual' => 5000,
            'satuan' => 'Pcs', 'min_order' => 1, 'status' => Produk::STATUS_AKTIF,
        ]);
    }

    private function isi(Pesanan $pesanan, Produk $produk, int $jumlah, int $harga = 5000): void
    {
        DetailPesanan::create([
            'id_pesanan' => $pesanan->id_pesanan, 'id_produk' => $produk->id_produk,
            'jumlah' => $jumlah, 'harga_satuan' => $harga, 'subtotal' => $jumlah * $harga,
        ]);
    }

    private function laporan(): LaporanService
    {
        return app(LaporanService::class);
    }

    public function test_tamu_dialihkan_ke_halaman_login(): void
    {
        $this->get('/admin/laporan')->assertRedirect(route('admin.login'));
    }

    public function test_pendapatan_hanya_dari_pesanan_lunas_yang_tidak_dibatalkan(): void
    {
        $po = $this->buatPo();
        $this->buatPesanan($po, ['total_bayar' => 100000]);
        $this->buatPesanan($po, ['total_bayar' => 50000, 'ongkir' => 10000]);
        $this->buatPesanan($po, ['total_bayar' => 70000, 'status_bayar' => Pesanan::BAYAR_BELUM]);
        $this->buatPesanan($po, ['total_bayar' => 30000, 'status_bayar' => Pesanan::BAYAR_MENUNGGU]);
        $this->buatPesanan($po, ['total_bayar' => 20000, 'status_bayar' => Pesanan::BAYAR_DITOLAK]);
        $this->buatPesanan($po, ['total_bayar' => 40000, 'status_pesanan' => Pesanan::PESANAN_DIBATALKAN]);

        $r = $this->laporan()->ringkasan();

        $this->assertSame(2, $r['jumlah']);
        $this->assertSame(150000.0, $r['pendapatan']);
        $this->assertSame(10000.0, $r['ongkir']);
        $this->assertSame(4, $r['lainnya']);

        $this->masukSebagaiAdmin();
        $this->get('/admin/laporan')
            ->assertOk()
            ->assertSee('Rp 150.000')
            ->assertSee('termasuk ongkir Rp 10.000');
    }

    public function test_cod_baru_dihitung_setelah_lunas(): void
    {
        $po = $this->buatPo();
        $this->buatPesanan($po, ['metode_bayar' => Pesanan::METODE_BAYAR_COD, 'status_bayar' => Pesanan::BAYAR_BELUM, 'total_bayar' => 25000]);
        $this->buatPesanan($po, ['metode_bayar' => Pesanan::METODE_BAYAR_COD, 'status_bayar' => Pesanan::BAYAR_LUNAS,
            'status_pesanan' => Pesanan::PESANAN_SELESAI, 'total_bayar' => 35000]);

        $r = $this->laporan()->ringkasan();

        $this->assertSame(1, $r['jumlah']);
        $this->assertSame(35000.0, $r['pendapatan']);
        $this->assertSame(1, $r['lainnya']);
    }

    public function test_filter_periode_po(): void
    {
        $a = $this->buatPo('PO Satu');
        $b = $this->buatPo('PO Dua');
        $this->buatPesanan($a, ['nama_pelanggan' => 'Siti Satu', 'total_bayar' => 100000]);
        $this->buatPesanan($b, ['nama_pelanggan' => 'Budi Dua', 'total_bayar' => 60000]);

        $this->assertSame(100000.0, $this->laporan()->ringkasan($a->id_po)['pendapatan']);
        $this->assertSame(160000.0, $this->laporan()->ringkasan()['pendapatan']);

        $this->masukSebagaiAdmin();
        $this->get('/admin/laporan?po='.$b->id_po)
            ->assertOk()
            ->assertSee('Rp 60.000')
            ->assertSee('Budi Dua')
            ->assertDontSee('Siti Satu');
    }

    public function test_filter_periode_tidak_valid_dianggap_semua_periode(): void
    {
        $po = $this->buatPo();
        $this->buatPesanan($po, ['nama_pelanggan' => 'Siti Satu']);
        $this->masukSebagaiAdmin();

        foreach (['po=abc', 'po=9999', 'po[]=1', 'po='] as $query) {
            $this->get("/admin/laporan?$query")->assertOk()->assertSee('Siti Satu');
        }
    }

    public function test_produk_terlaris_hanya_menghitung_pesanan_yang_dihitung(): void
    {
        $po = $this->buatPo();
        $x = $this->buatProduk('Donat X');
        $y = $this->buatProduk('Roti Y');

        $this->isi($this->buatPesanan($po), $x, 5);
        $this->isi($this->buatPesanan($po), $y, 8);
        $this->isi($this->buatPesanan($po, ['status_bayar' => Pesanan::BAYAR_BELUM]), $x, 10);       // tidak dihitung
        $this->isi($this->buatPesanan($po, ['status_pesanan' => Pesanan::PESANAN_DIBATALKAN]), $x, 20); // tidak dihitung

        $terlaris = $this->laporan()->produkTerlaris();

        $this->assertCount(2, $terlaris);
        $this->assertSame('Roti Y', $terlaris[0]->nama_produk);
        $this->assertSame(8, (int) $terlaris[0]->terjual);
        $this->assertSame(40000.0, (float) $terlaris[0]->pendapatan);
        $this->assertSame('Donat X', $terlaris[1]->nama_produk);
        $this->assertSame(5, (int) $terlaris[1]->terjual);
    }

    public function test_produk_terlaris_mengikuti_filter_periode_dan_dibatasi_sepuluh(): void
    {
        $a = $this->buatPo('PO Satu');
        $b = $this->buatPo('PO Dua');
        $this->isi($this->buatPesanan($a), $this->buatProduk('Hanya A'), 3);
        $this->isi($this->buatPesanan($b), $this->buatProduk('Hanya B'), 4);

        $this->assertSame(['Hanya A'], $this->laporan()->produkTerlaris($a->id_po)->pluck('nama_produk')->all());

        for ($i = 1; $i <= 12; $i++) {
            $this->isi($this->buatPesanan($b), $this->buatProduk("Produk $i"), 1);
        }

        $this->assertCount(10, $this->laporan()->produkTerlaris());
    }

    public function test_daftar_transaksi_dibagi_per_halaman(): void
    {
        $po = $this->buatPo();
        for ($i = 0; $i < 21; $i++) {
            $this->buatPesanan($po);
        }

        $this->masukSebagaiAdmin();
        $this->get('/admin/laporan')->assertOk()->assertSee('Halaman 1 dari 2');
    }

    public function test_tanpa_data_menampilkan_nol_dan_pesan_kosong(): void
    {
        $this->masukSebagaiAdmin();

        $this->get('/admin/laporan')
            ->assertOk()
            ->assertSee('Rp 0')
            ->assertSee('Belum ada produk terjual.')
            ->assertSee('Belum ada transaksi.');
    }

    public function test_data_pelanggan_di_escape_dan_kontak_tidak_ditampilkan(): void
    {
        $po = $this->buatPo();
        $this->buatPesanan($po, ['nama_pelanggan' => '<b>x</b>', 'alamat' => 'Jl. Rahasia No. 1']);
        $this->masukSebagaiAdmin();

        $this->get('/admin/laporan')
            ->assertSee('&lt;b&gt;x&lt;/b&gt;', false)
            ->assertDontSee('<b>x</b>', false)
            ->assertDontSee('081234567890')
            ->assertDontSee('Jl. Rahasia');
    }
}
