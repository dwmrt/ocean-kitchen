<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\PeriodePo;
use App\Models\Pesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUbahStatusTest extends TestCase
{
    use RefreshDatabase;

    private PeriodePo $po;
    private int $urut = 0;

    protected function setUp(): void
    {
        parent::setUp();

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

    /** Bawaan: non-tunai, sudah lunas, status pesanan baru. */
    private function buatPesanan(array $ubah = []): Pesanan
    {
        $this->urut++;

        return Pesanan::create(array_merge([
            'kode_pesanan' => 'OK-TES'.str_pad((string) $this->urut, 5, '0', STR_PAD_LEFT),
            'id_po' => $this->po->id_po,
            'nama_pelanggan' => 'Budi Santoso',
            'no_hp' => '081234567890',
            'metode_terima' => Pesanan::METODE_AMBIL,
            'jadwal_terima' => '2026-11-27 14:00:00',
            'ongkir' => 0,
            'total_bayar' => 130000,
            'metode_bayar' => Pesanan::METODE_BAYAR_NON_TUNAI,
            'status_bayar' => Pesanan::BAYAR_LUNAS,
            'bukti_bayar' => 'bukti/tes.png',
            'status_pesanan' => Pesanan::PESANAN_BARU,
        ], $ubah));
    }

    private function ubah(Pesanan $pesanan, string $status, ?string $alasan = null)
    {
        return $this->post("/admin/pesanan/{$pesanan->kode_pesanan}/status", array_filter([
            'status_pesanan' => $status,
            'alasan_batal' => $alasan,
        ]));
    }

    public function test_tamu_tidak_bisa_mengubah_status(): void
    {
        $pesanan = $this->buatPesanan();

        $this->ubah($pesanan, 'diproses')->assertRedirect(route('admin.login'));

        $this->assertSame(Pesanan::PESANAN_BARU, $pesanan->fresh()->status_pesanan);
    }

    public function test_alur_maju_dari_baru_sampai_selesai(): void
    {
        $admin = $this->masukSebagaiAdmin();
        $pesanan = $this->buatPesanan();

        foreach (['diproses', 'siap', 'selesai'] as $status) {
            $this->ubah($pesanan, $status)
                ->assertRedirect(route('admin.pesanan.show', $pesanan->kode_pesanan))
                ->assertSessionHas('status');

            $this->assertSame($status, $pesanan->fresh()->status_pesanan);
        }

        $this->assertSame($admin->id_admin, $pesanan->fresh()->id_admin);
    }

    public function test_id_admin_pertama_tidak_ditimpa(): void
    {
        $this->masukSebagaiAdmin();
        $pertama = $this->buatAdmin('adminpertama');
        $pesanan = $this->buatPesanan(['id_admin' => $pertama->id_admin]);

        $this->ubah($pesanan, 'diproses');

        $this->assertSame($pertama->id_admin, $pesanan->fresh()->id_admin);
    }

    public function test_non_tunai_belum_lunas_tidak_bisa_diproses(): void
    {
        $this->masukSebagaiAdmin();

        foreach ([Pesanan::BAYAR_BELUM, Pesanan::BAYAR_MENUNGGU, Pesanan::BAYAR_DITOLAK] as $statusBayar) {
            $pesanan = $this->buatPesanan(['status_bayar' => $statusBayar]);

            $this->ubah($pesanan, 'diproses')->assertSessionHasErrors('ubah_status');

            $this->assertSame(Pesanan::PESANAN_BARU, $pesanan->fresh()->status_pesanan, $statusBayar);
        }
    }

    public function test_cod_boleh_langsung_diproses_dan_lunas_saat_selesai(): void
    {
        $this->masukSebagaiAdmin();
        $pesanan = $this->buatPesanan([
            'metode_bayar' => Pesanan::METODE_BAYAR_COD,
            'status_bayar' => Pesanan::BAYAR_BELUM,
            'bukti_bayar' => null,
        ]);

        $this->ubah($pesanan, 'diproses')->assertSessionHasNoErrors();
        $this->assertSame(Pesanan::BAYAR_BELUM, $pesanan->fresh()->status_bayar);

        $this->ubah($pesanan, 'siap');
        $this->assertSame(Pesanan::BAYAR_BELUM, $pesanan->fresh()->status_bayar);

        $this->ubah($pesanan, 'selesai');
        $this->assertSame(Pesanan::PESANAN_SELESAI, $pesanan->fresh()->status_pesanan);
        $this->assertSame(Pesanan::BAYAR_LUNAS, $pesanan->fresh()->status_bayar);
    }

    public function test_pembatalan_wajib_alasan(): void
    {
        $this->masukSebagaiAdmin();
        $pesanan = $this->buatPesanan();

        $this->ubah($pesanan, 'dibatalkan')->assertSessionHasErrors('alasan_batal');
        $this->ubah($pesanan, 'dibatalkan', 'abc')->assertSessionHasErrors('alasan_batal');
        $this->assertSame(Pesanan::PESANAN_BARU, $pesanan->fresh()->status_pesanan);

        $this->ubah($pesanan, 'dibatalkan', 'Pelanggan membatalkan lewat WhatsApp')->assertSessionHasNoErrors();

        $pesanan->refresh();
        $this->assertSame(Pesanan::PESANAN_DIBATALKAN, $pesanan->status_pesanan);
        $this->assertSame('Pelanggan membatalkan lewat WhatsApp', $pesanan->alasan_batal);
    }

    public function test_loncat_mundur_dan_status_akhir_ditolak_sistem(): void
    {
        $this->masukSebagaiAdmin();

        $kasus = [
            ['baru', 'siap'], ['baru', 'selesai'], ['siap', 'diproses'],
            ['selesai', 'diproses'], ['selesai', 'dibatalkan'], ['dibatalkan', 'diproses'],
        ];

        foreach ($kasus as [$awal, $tujuan]) {
            $pesanan = $this->buatPesanan(['status_pesanan' => $awal]);

            $this->ubah($pesanan, $tujuan, 'Alasan yang cukup panjang')->assertSessionHasErrors('ubah_status');

            $this->assertSame($awal, $pesanan->fresh()->status_pesanan, "$awal -> $tujuan");
        }
    }

    public function test_status_tidak_dikenal_ditolak(): void
    {
        $this->masukSebagaiAdmin();
        $pesanan = $this->buatPesanan();

        $this->ubah($pesanan, 'ngawur')->assertSessionHasErrors('status_pesanan');
    }

    public function test_form_di_halaman_detail_hanya_menawarkan_status_yang_boleh(): void
    {
        $this->masukSebagaiAdmin();
        $baru = $this->buatPesanan();
        $selesai = $this->buatPesanan(['status_pesanan' => Pesanan::PESANAN_SELESAI]);
        $belumLunas = $this->buatPesanan(['status_bayar' => Pesanan::BAYAR_BELUM, 'bukti_bayar' => null]);

        $this->get("/admin/pesanan/{$baru->kode_pesanan}")
            ->assertSee('value="diproses"', false)
            ->assertSee('value="dibatalkan"', false)
            ->assertDontSee('value="selesai"', false);

        $this->get("/admin/pesanan/{$selesai->kode_pesanan}")->assertSee('Status akhir');

        $this->get("/admin/pesanan/{$belumLunas->kode_pesanan}")
            ->assertDontSee('value="diproses"', false)
            ->assertSee('baru bisa diproses setelah pembayarannya lunas');
    }
}
