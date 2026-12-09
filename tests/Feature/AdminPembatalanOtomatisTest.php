<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\PeriodePo;
use App\Models\Pesanan;
use App\Services\PembatalanOtomatisService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPembatalanOtomatisTest extends TestCase
{
    use RefreshDatabase;

    private PeriodePo $po;
    private int $urut = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-10 10:00:00'));

        $this->po = PeriodePo::create([
            'nama_periode' => 'PO Tes',
            'tanggal_buka' => '2026-12-07',
            'tanggal_tutup' => '2026-12-12',
            'tanggal_terima' => '2026-12-17',
            'status' => PeriodePo::STATUS_AKTIF,
        ]);
    }

    private function masukSebagaiAdmin(): void
    {
        $this->actingAs(Admin::forceCreate([
            'nama' => 'Admin Tes',
            'username' => 'admintes',
            'password' => bcrypt('rahasia12345'),
        ]), 'admin');
    }

    /** Bawaan: non-tunai, belum dibayar, batas bayar sudah lewat (kedaluwarsa). */
    private function buatPesanan(array $ubah = []): Pesanan
    {
        $this->urut++;

        return Pesanan::create(array_merge([
            'kode_pesanan' => 'OK-TES'.str_pad((string) $this->urut, 5, '0', STR_PAD_LEFT),
            'id_po' => $this->po->id_po,
            'nama_pelanggan' => 'Budi Santoso',
            'no_hp' => '081234567890',
            'metode_terima' => Pesanan::METODE_AMBIL,
            'jadwal_terima' => '2026-12-17 14:00:00',
            'ongkir' => 0,
            'total_bayar' => 130000,
            'metode_bayar' => Pesanan::METODE_BAYAR_NON_TUNAI,
            'batas_bayar' => now()->subHour(),
            'status_bayar' => Pesanan::BAYAR_BELUM,
            'status_pesanan' => Pesanan::PESANAN_BARU,
        ], $ubah));
    }

    public function test_daftar_admin_membatalkan_pesanan_yang_kedaluwarsa(): void
    {
        $this->masukSebagaiAdmin();
        $belum = $this->buatPesanan();
        $ditolak = $this->buatPesanan(['status_bayar' => Pesanan::BAYAR_DITOLAK]);

        $this->get('/admin/pesanan')->assertOk();

        foreach ([$belum, $ditolak] as $pesanan) {
            $pesanan->refresh();
            $this->assertSame(Pesanan::PESANAN_DIBATALKAN, $pesanan->status_pesanan);
            $this->assertSame(PembatalanOtomatisService::ALASAN, $pesanan->alasan_batal);
        }
    }

    public function test_pesanan_yang_tidak_kedaluwarsa_tetap_utuh(): void
    {
        $this->masukSebagaiAdmin();

        $kasus = [
            'menunggu verifikasi' => ['status_bayar' => Pesanan::BAYAR_MENUNGGU, 'bukti_bayar' => 'bukti/tes.png'],
            'belum lewat batas' => ['batas_bayar' => now()->addHour()],
            'cod' => ['metode_bayar' => Pesanan::METODE_BAYAR_COD, 'batas_bayar' => null],
            'lunas' => ['status_bayar' => Pesanan::BAYAR_LUNAS],
            'sudah diproses' => ['status_bayar' => Pesanan::BAYAR_LUNAS, 'status_pesanan' => Pesanan::PESANAN_DIPROSES],
        ];

        $dibuat = [];
        foreach ($kasus as $nama => $ubah) {
            $dibuat[$nama] = $this->buatPesanan($ubah);
        }

        $this->get('/admin/pesanan')->assertOk();

        foreach ($dibuat as $nama => $pesanan) {
            $this->assertNotSame(
                Pesanan::PESANAN_DIBATALKAN,
                $pesanan->fresh()->status_pesanan,
                "Pesanan ikut dibatalkan pada kasus: $nama"
            );
        }
    }

    public function test_detail_hanya_membatalkan_pesanan_yang_dibuka(): void
    {
        $this->masukSebagaiAdmin();
        $dibuka = $this->buatPesanan();
        $lain = $this->buatPesanan();

        $this->get("/admin/pesanan/{$dibuka->kode_pesanan}")
            ->assertOk()
            ->assertSee(PembatalanOtomatisService::ALASAN);

        $this->assertSame(Pesanan::PESANAN_DIBATALKAN, $dibuka->fresh()->status_pesanan);
        $this->assertSame(Pesanan::PESANAN_BARU, $lain->fresh()->status_pesanan);
    }

    public function test_tamu_tidak_memicu_pembatalan(): void
    {
        $pesanan = $this->buatPesanan();

        $this->get('/admin/pesanan')->assertRedirect(route('admin.login'));

        $this->assertSame(Pesanan::PESANAN_BARU, $pesanan->fresh()->status_pesanan);
    }
}
