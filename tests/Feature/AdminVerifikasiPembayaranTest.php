<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\PeriodePo;
use App\Models\Pesanan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminVerifikasiPembayaranTest extends TestCase
{
    use RefreshDatabase;

    private PeriodePo $po;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-18 10:00:00'));

        $this->po = PeriodePo::create([
            'nama_periode' => 'PO Tes',
            'tanggal_buka' => '2026-11-17',
            'tanggal_tutup' => '2026-11-22',
            'tanggal_terima' => '2026-11-27',
            'status' => PeriodePo::STATUS_AKTIF,
        ]);
    }

    private function buatAdmin(string $username = 'admintes'): Admin
    {
        return Admin::forceCreate([
            'nama' => 'Admin '.$username,
            'username' => $username,
            'password' => bcrypt('rahasia12345'),
        ]);
    }

    private function masukSebagaiAdmin(): Admin
    {
        $admin = $this->buatAdmin();
        $this->actingAs($admin, 'admin');

        return $admin;
    }

    private function buatPesanan(array $ubah = []): Pesanan
    {
        return Pesanan::create(array_merge([
            'kode_pesanan' => 'OK-TES00001',
            'id_po' => $this->po->id_po,
            'nama_pelanggan' => 'Budi Santoso',
            'no_hp' => '081234567890',
            'metode_terima' => Pesanan::METODE_AMBIL,
            'jadwal_terima' => '2026-11-27 14:00:00',
            'ongkir' => 0,
            'total_bayar' => 130000,
            'metode_bayar' => Pesanan::METODE_BAYAR_NON_TUNAI,
            'batas_bayar' => now()->addHours(2),
            'status_bayar' => Pesanan::BAYAR_MENUNGGU,
            'bukti_bayar' => 'bukti/tes.png',
            'status_pesanan' => Pesanan::PESANAN_BARU,
        ], $ubah));
    }

    public function test_tamu_tidak_bisa_memverifikasi(): void
    {
        $pesanan = $this->buatPesanan();

        $this->post('/admin/pesanan/OK-TES00001/verifikasi/setuju')->assertRedirect(route('admin.login'));
        $this->post('/admin/pesanan/OK-TES00001/verifikasi/tolak', ['alasan_tolak' => 'Nominal salah'])
            ->assertRedirect(route('admin.login'));

        $this->assertSame(Pesanan::BAYAR_MENUNGGU, $pesanan->fresh()->status_bayar);
    }

    public function test_setuju_menandai_lunas_dan_mengisi_id_admin(): void
    {
        $admin = $this->masukSebagaiAdmin();
        $pesanan = $this->buatPesanan();

        $this->post('/admin/pesanan/OK-TES00001/verifikasi/setuju')
            ->assertRedirect(route('admin.pesanan.show', 'OK-TES00001'))
            ->assertSessionHas('status');

        $pesanan->refresh();
        $this->assertSame(Pesanan::BAYAR_LUNAS, $pesanan->status_bayar);
        $this->assertSame($admin->id_admin, $pesanan->id_admin);
        $this->assertNull($pesanan->alasan_tolak);
    }

    public function test_id_admin_pertama_tidak_ditimpa_admin_berikutnya(): void
    {
        $this->masukSebagaiAdmin();
        $pertama = $this->buatAdmin('adminpertama');
        $pesanan = $this->buatPesanan(['id_admin' => $pertama->id_admin]);

        $this->post('/admin/pesanan/OK-TES00001/verifikasi/setuju');

        $this->assertSame($pertama->id_admin, $pesanan->fresh()->id_admin);
    }

    public function test_tolak_menyimpan_alasan_dan_memperpanjang_batas_bayar_24_jam(): void
    {
        $admin = $this->masukSebagaiAdmin();
        $pesanan = $this->buatPesanan();

        $this->post('/admin/pesanan/OK-TES00001/verifikasi/tolak', ['alasan_tolak' => 'Nominal tidak sesuai'])
            ->assertRedirect(route('admin.pesanan.show', 'OK-TES00001'))
            ->assertSessionHas('status');

        $pesanan->refresh();
        $this->assertSame(Pesanan::BAYAR_DITOLAK, $pesanan->status_bayar);
        $this->assertSame('Nominal tidak sesuai', $pesanan->alasan_tolak);
        $this->assertSame('2026-11-19 10:00:00', $pesanan->batas_bayar->format('Y-m-d H:i:s'));
        $this->assertSame($admin->id_admin, $pesanan->id_admin);
    }

    public function test_tolak_wajib_memakai_alasan_yang_layak(): void
    {
        $this->masukSebagaiAdmin();
        $pesanan = $this->buatPesanan();

        foreach (['', 'abc', str_repeat('x', 256)] as $alasan) {
            $this->post('/admin/pesanan/OK-TES00001/verifikasi/tolak', ['alasan_tolak' => $alasan])
                ->assertSessionHasErrors('alasan_tolak');
        }

        $this->assertSame(Pesanan::BAYAR_MENUNGGU, $pesanan->fresh()->status_bayar);
    }

    public function test_pesanan_yang_tidak_menunggu_verifikasi_ditolak_sistem(): void
    {
        $this->masukSebagaiAdmin();

        $kasus = [
            'cod' => ['metode_bayar' => Pesanan::METODE_BAYAR_COD, 'status_bayar' => Pesanan::BAYAR_BELUM, 'bukti_bayar' => null],
            'sudah lunas' => ['status_bayar' => Pesanan::BAYAR_LUNAS],
            'belum dibayar' => ['status_bayar' => Pesanan::BAYAR_BELUM, 'bukti_bayar' => null],
            'dibatalkan' => ['status_pesanan' => Pesanan::PESANAN_DIBATALKAN],
        ];

        $urut = 0;
        foreach ($kasus as $nama => $ubah) {
            $kode = 'OK-TES9000'.(++$urut);
            $pesanan = $this->buatPesanan($ubah + ['kode_pesanan' => $kode]);
            $awal = $pesanan->status_bayar;

            $this->post("/admin/pesanan/$kode/verifikasi/setuju")->assertSessionHasErrors('verifikasi');
            $this->post("/admin/pesanan/$kode/verifikasi/tolak", ['alasan_tolak' => 'Nominal tidak sesuai'])
                ->assertSessionHasErrors('verifikasi');

            $this->assertSame($awal, $pesanan->fresh()->status_bayar, "Status berubah pada kasus: $nama");
        }
    }

    public function test_kode_tidak_dikenal_menghasilkan_404(): void
    {
        $this->masukSebagaiAdmin();

        $this->post('/admin/pesanan/OK-TIDAKADA/verifikasi/setuju')->assertNotFound();
    }

    public function test_tombol_verifikasi_hanya_muncul_saat_menunggu_verifikasi(): void
    {
        $this->masukSebagaiAdmin();
        $this->buatPesanan();
        $this->buatPesanan(['kode_pesanan' => 'OK-TES00002', 'status_bayar' => Pesanan::BAYAR_LUNAS]);

        $this->get('/admin/pesanan/OK-TES00001')->assertOk()->assertSee('Setujui')->assertSee('Tolak bukti');
        $this->get('/admin/pesanan/OK-TES00002')->assertOk()->assertDontSee('Setujui');
    }
}
