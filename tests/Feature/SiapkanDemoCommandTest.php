<?php

namespace Tests\Feature;

use App\Console\Commands\SiapkanDemoCommand;
use App\Models\BahanBaku;
use App\Models\DetailPesanan;
use App\Models\PeriodePo;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Services\LaporanService;
use App\Services\PembatalanOtomatisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiapkanDemoCommandTest extends TestCase
{
    use RefreshDatabase;

    private const TANGGAL = ['--buka' => '2026-12-21', '--tutup' => '2026-12-28', '--terima' => '2026-12-31'];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->app['env'] = 'local';

        foreach (['Donat toping' => 5000, 'Bomboloni' => 4000, 'Classic brownies' => 65000] as $nama => $harga) {
            Produk::create([
                'nama_produk' => $nama, 'kategori' => 'Roti', 'harga_jual' => $harga,
                'satuan' => 'Pcs', 'min_order' => 3, 'status' => Produk::STATUS_AKTIF,
            ]);
        }
    }

    /** Data lama: satu periode, satu pesanan, dan satu berkas bukti. */
    private function buatDataLama(): void
    {
        $po = PeriodePo::create([
            'nama_periode' => 'PO Lama', 'tanggal_buka' => '2026-11-01', 'tanggal_tutup' => '2026-11-05',
            'tanggal_terima' => '2026-11-10', 'status' => PeriodePo::STATUS_DITUTUP,
        ]);

        Pesanan::create([
            'kode_pesanan' => 'OK-LAMA0001', 'id_po' => $po->id_po, 'nama_pelanggan' => 'Pelanggan Lama',
            'no_hp' => '081111111111', 'metode_terima' => Pesanan::METODE_AMBIL, 'jadwal_terima' => '2026-11-10 14:00:00',
            'ongkir' => 0, 'total_bayar' => 1000, 'metode_bayar' => Pesanan::METODE_BAYAR_COD,
            'status_bayar' => Pesanan::BAYAR_BELUM, 'status_pesanan' => Pesanan::PESANAN_BARU,
        ]);

        Storage::disk('local')->put('bukti/lama.png', 'isi');
    }

    private function jalankan(array $opsi = [])
    {
        return $this->artisan('demo:siapkan', array_merge(['--yes' => true], $opsi));
    }

    public function test_menolak_di_luar_lokal(): void
    {
        $this->buatDataLama();
        $this->app['env'] = 'production';

        $this->jalankan()->assertFailed();

        $this->assertSame(1, Pesanan::count());
        Storage::disk('local')->assertExists('bukti/lama.png');
    }

    public function test_batal_kalau_tidak_dikonfirmasi(): void
    {
        $this->buatDataLama();

        $this->artisan('demo:siapkan')
            ->expectsConfirmation(SiapkanDemoCommand::PERTANYAAN, 'no')
            ->assertSuccessful();

        $this->assertSame(1, Pesanan::count());
        $this->assertSame('PO Lama', PeriodePo::firstOrFail()->nama_periode);
    }

    public function test_menghapus_data_lama_dan_membuat_periode_serta_delapan_pesanan(): void
    {
        $this->buatDataLama();

        $this->jalankan(self::TANGGAL)->assertSuccessful();

        $this->assertSame(1, PeriodePo::count());
        $po = PeriodePo::firstOrFail();
        $this->assertSame('PO Demo', $po->nama_periode);
        $this->assertSame('aktif', $po->status);
        $this->assertSame('2026-12-21', $po->tanggal_buka->toDateString());
        $this->assertSame('2026-12-28', $po->tanggal_tutup->toDateString());
        $this->assertSame('2026-12-31', $po->tanggal_terima->toDateString());

        $this->assertSame(8, Pesanan::count());
        $this->assertDatabaseMissing('pesanan', ['kode_pesanan' => 'OK-LAMA0001']);
        $this->assertGreaterThanOrEqual(8, DetailPesanan::count());

        foreach (Pesanan::all() as $p) {
            $this->assertSame('2026-12-31', $p->jadwal_terima->toDateString());
            $this->assertMatchesRegularExpression('/^OK-[A-Z2-9]{8}$/', $p->kode_pesanan);
        }

        // dua pesanan punya bukti (menunggu verifikasi dan ditolak); bukti lama terhapus
        Storage::disk('local')->assertMissing('bukti/lama.png');
        $this->assertCount(2, Storage::disk('local')->files('bukti'));
    }

    public function test_data_master_tidak_tersentuh(): void
    {
        BahanBaku::forceCreate(['nama_bahan' => 'Tepung', 'satuan' => 'gram', 'jumlah' => 1000, 'harga_bahan' => 14000, 'harga_estimasi' => false]);

        $this->jalankan()->assertSuccessful();

        $this->assertSame(3, Produk::count());
        $this->assertSame(1, BahanBaku::count());
    }

    public function test_pesanan_demo_masuk_laporan_dan_tidak_langsung_dibatalkan(): void
    {
        $this->jalankan(self::TANGGAL)->assertSuccessful();

        // lunas dan tidak dibatalkan: demo 1, 2, dan 5 (COD yang selesai)
        $ringkasan = app(LaporanService::class)->ringkasan();
        $this->assertSame(3, $ringkasan['jumlah']);
        $this->assertGreaterThan(0, $ringkasan['pendapatan']);
        $this->assertSame(5, $ringkasan['lainnya']);

        $this->assertSame(0, app(PembatalanOtomatisService::class)->batalkanKedaluwarsa());
    }

    public function test_rentang_tanggal_yang_salah_ditolak_tanpa_menghapus_apa_pun(): void
    {
        $this->buatDataLama();

        $this->jalankan(['--buka' => '2026-12-28', '--tutup' => '2026-12-21'])->assertFailed();
        $this->jalankan(['--tutup' => '31-12-2026'])->assertFailed();
        $this->jalankan(['--tutup' => '2026-02-31'])->assertFailed();

        $this->assertSame(1, Pesanan::count());
        Storage::disk('local')->assertExists('bukti/lama.png');
    }

    public function test_tanpa_produk_aktif_ditolak(): void
    {
        $this->buatDataLama();
        Produk::query()->update(['status' => Produk::STATUS_NONAKTIF]);

        $this->jalankan()->assertFailed();

        $this->assertSame(1, Pesanan::count());
    }

    public function test_opsi_hpp_menyimpan_hpp_produk_yang_punya_komposisi(): void
    {
        $donat = Produk::where('nama_produk', 'Donat toping')->firstOrFail();
        BahanBaku::forceCreate(['nama_bahan' => 'Tepung', 'satuan' => 'gram', 'jumlah' => 1000, 'harga_bahan' => 14000, 'harga_estimasi' => false]);
        DB::table('komposisi_produk')->insert([
            'id_produk' => $donat->id_produk,
            'id_bahan' => BahanBaku::where('nama_bahan', 'Tepung')->value('id_bahan'),
            'jumlah_pakai' => 250,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->jalankan(['--hpp' => true])->assertSuccessful();

        $this->assertSame(3500.0, (float) $donat->fresh()->hpp);
        $this->assertNull(Produk::where('nama_produk', 'Bomboloni')->firstOrFail()->hpp);
    }
}
