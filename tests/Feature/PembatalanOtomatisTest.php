<?php

namespace Tests\Feature;

use App\Models\PeriodePo;
use App\Models\Pesanan;
use App\Services\PembatalanOtomatisService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PembatalanOtomatisTest extends TestCase
{
    use RefreshDatabase;

    private PeriodePo $po;
    private int $urut = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-11-18 10:00:00'));

        $this->po = PeriodePo::create([
            'nama_periode' => 'PO Tes',
            'tanggal_buka' => '2026-11-17',
            'tanggal_tutup' => '2026-11-22',
            'tanggal_terima' => '2026-11-27',
            'status' => PeriodePo::STATUS_AKTIF,
        ]);
    }

    /** Pesanan yang batas bayarnya jatuh pada 2026-11-19 10:00:00 (kecuali diubah). */
    private function buatPesanan(array $ubah = []): Pesanan
    {
        $this->urut++;

        return Pesanan::create(array_merge([
            'kode_pesanan' => 'OK-TEST'.str_pad((string) $this->urut, 4, '0', STR_PAD_LEFT),
            'id_po' => $this->po->id_po,
            'nama_pelanggan' => 'Sinta Dewi',
            'no_hp' => '081234567890',
            'metode_terima' => 'ambil',
            'jadwal_terima' => '2026-11-27 14:00:00',
            'ongkir' => 0,
            'total_bayar' => 130000,
            'metode_bayar' => Pesanan::METODE_BAYAR_NON_TUNAI,
            'batas_bayar' => '2026-11-19 10:00:00',
            'status_bayar' => Pesanan::BAYAR_BELUM,
            'status_pesanan' => Pesanan::PESANAN_BARU,
        ], $ubah));
    }

    private function lewatiBatas(): void
    {
        $this->travelTo(Carbon::parse('2026-11-19 10:00:01'));
    }

    private function service(): PembatalanOtomatisService
    {
        return app(PembatalanOtomatisService::class);
    }

    public function test_pesanan_belum_dibayar_yang_lewat_batas_dibatalkan(): void
    {
        $p = $this->buatPesanan();
        $this->lewatiBatas();

        $this->assertSame(1, $this->service()->batalkanKedaluwarsa());

        $p->refresh();
        $this->assertSame('dibatalkan', $p->status_pesanan);
        $this->assertSame('Batas waktu pembayaran terlewati', $p->alasan_batal);
        $this->assertSame('belum_dibayar', $p->status_bayar);   // status bayar tidak diubah
    }

    public function test_belum_lewat_batas_tidak_dibatalkan(): void
    {
        $p = $this->buatPesanan();
        $this->travelTo(Carbon::parse('2026-11-19 09:59:00'));

        $this->assertSame(0, $this->service()->batalkanKedaluwarsa());
        $this->assertSame('baru', $p->fresh()->status_pesanan);
    }

    public function test_tepat_pada_batas_masih_hidup_satu_detik_kemudian_dibatalkan(): void
    {
        $p = $this->buatPesanan();

        $this->travelTo(Carbon::parse('2026-11-19 10:00:00'));
        $this->assertSame(0, $this->service()->batalkanKedaluwarsa());

        $this->travelTo(Carbon::parse('2026-11-19 10:00:01'));
        $this->assertSame(1, $this->service()->batalkanKedaluwarsa());
        $this->assertSame('dibatalkan', $p->fresh()->status_pesanan);
    }

    public function test_bukti_ditolak_yang_lewat_batas_ikut_dibatalkan(): void
    {
        $p = $this->buatPesanan(['status_bayar' => Pesanan::BAYAR_DITOLAK, 'alasan_tolak' => 'Nominal tidak sesuai']);
        $this->lewatiBatas();

        $this->assertSame(1, $this->service()->batalkanKedaluwarsa());
        $this->assertSame('dibatalkan', $p->fresh()->status_pesanan);
    }

    public function test_yang_tidak_boleh_dibatalkan(): void
    {
        $menunggu = $this->buatPesanan(['status_bayar' => Pesanan::BAYAR_MENUNGGU]);
        $lunas = $this->buatPesanan(['status_bayar' => Pesanan::BAYAR_LUNAS, 'status_pesanan' => Pesanan::PESANAN_DIPROSES]);
        $cod = $this->buatPesanan(['metode_bayar' => Pesanan::METODE_BAYAR_COD, 'batas_bayar' => null]);
        $sudahBatal = $this->buatPesanan([
            'status_pesanan' => Pesanan::PESANAN_DIBATALKAN,
            'alasan_batal' => 'Dibatalkan admin atas permintaan pelanggan',
        ]);
        $this->lewatiBatas();

        $this->assertSame(0, $this->service()->batalkanKedaluwarsa());

        $this->assertSame('baru', $menunggu->fresh()->status_pesanan);       // menunggu verifikasi aman
        $this->assertSame('diproses', $lunas->fresh()->status_pesanan);
        $this->assertSame('baru', $cod->fresh()->status_pesanan);
        $this->assertSame('Dibatalkan admin atas permintaan pelanggan', $sudahBatal->fresh()->alasan_batal);
    }

    public function test_banyak_pesanan_sekaligus_hanya_yang_kedaluwarsa(): void
    {
        $a = $this->buatPesanan();
        $b = $this->buatPesanan();
        $c = $this->buatPesanan();
        $aman = $this->buatPesanan(['batas_bayar' => '2026-11-20 10:00:00']);
        $this->lewatiBatas();

        $this->assertSame(3, $this->service()->batalkanKedaluwarsa());
        $this->assertSame('baru', $aman->fresh()->status_pesanan);
    }

    public function test_perintah_artisan_membatalkan_dan_melaporkan_jumlahnya(): void
    {
        $this->buatPesanan();
        $this->buatPesanan();
        $this->lewatiBatas();

        $this->artisan('pesanan:batalkan-kedaluwarsa')
            ->expectsOutputToContain('2 pesanan dibatalkan')
            ->assertSuccessful();

        $this->assertSame(2, Pesanan::where('status_pesanan', 'dibatalkan')->count());
    }

    public function test_perintah_sudah_terdaftar_di_penjadwal(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('pesanan:batalkan-kedaluwarsa')
            ->assertSuccessful();
    }

    public function test_membuka_halaman_status_membatalkan_pesanan_kedaluwarsa(): void
    {
        $p = $this->buatPesanan();
        $this->lewatiBatas();

        $this->get('/pesanan/'.$p->kode_pesanan)
            ->assertOk()
            ->assertSee('Pesanan dibatalkan')
            ->assertSee('Batas waktu pembayaran terlewati');

        $this->assertSame('dibatalkan', $p->fresh()->status_pesanan);
    }

    public function test_membuka_halaman_bayar_membatalkan_pesanan_kedaluwarsa(): void
    {
        $p = $this->buatPesanan();
        $this->lewatiBatas();

        $this->get('/pesanan/'.$p->kode_pesanan.'/bayar')
            ->assertOk()
            ->assertSee('Pesanan dibatalkan')
            ->assertDontSee('name="bukti_bayar"', false);

        $this->assertSame('dibatalkan', $p->fresh()->status_pesanan);
    }

    public function test_halaman_status_pesanan_yang_belum_kedaluwarsa_tidak_berubah(): void
    {
        $p = $this->buatPesanan();
        $this->travelTo(Carbon::parse('2026-11-19 09:00:00'));

        $this->get('/pesanan/'.$p->kode_pesanan)
            ->assertOk()
            ->assertSee('Pesanan diterima');

        $this->assertSame('baru', $p->fresh()->status_pesanan);
    }

    public function test_setelah_dibatalkan_pelanggan_tidak_bisa_mengunggah_bukti(): void
    {
        $p = $this->buatPesanan();
        $this->lewatiBatas();
        $this->service()->batalkanKedaluwarsa();

        $this->post(
            '/pesanan/'.$p->kode_pesanan.'/bukti',
            ['bukti_bayar' => UploadedFile::fake()->image('struk.jpg')],
            ['Accept' => 'application/json']
        )->assertStatus(422)->assertJsonValidationErrors('bukti_bayar');

        $this->assertNull($p->fresh()->bukti_bayar);
    }

    public function test_pesanan_yang_buktinya_sudah_diunggah_tidak_dibatalkan_saat_halaman_dibuka(): void
    {
        $p = $this->buatPesanan(['status_bayar' => Pesanan::BAYAR_MENUNGGU]);
        $this->lewatiBatas();

        $this->get('/pesanan/'.$p->kode_pesanan)->assertOk()->assertSee('Menunggu verifikasi');

        $this->assertSame('baru', $p->fresh()->status_pesanan);
    }
}
