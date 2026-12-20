<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\PeriodePo;
use App\Models\Pesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Layout admin sudah menampilkan pesan sukses dan pesan error secara terpusat,
 * jadi view admin tidak boleh menampilkannya lagi (sebelumnya tampil dua kali).
 */
class PesanAdminTunggalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->actingAs(Admin::forceCreate([
            'nama' => 'Admin Tes',
            'username' => 'admintes',
            'password' => bcrypt('rahasia12345'),
        ]), 'admin');
    }

    private function buatPesanan(array $ubah = []): Pesanan
    {
        $po = PeriodePo::create([
            'nama_periode' => 'PO Tes',
            'tanggal_buka' => '2026-12-01',
            'tanggal_tutup' => '2026-12-05',
            'tanggal_terima' => '2026-12-10',
            'status' => PeriodePo::STATUS_AKTIF,
        ]);

        return Pesanan::create(array_merge([
            'kode_pesanan' => 'OK-TES00001',
            'id_po' => $po->id_po,
            'nama_pelanggan' => 'Budi Santoso',
            'no_hp' => '081234567890',
            'metode_terima' => Pesanan::METODE_AMBIL,
            'jadwal_terima' => '2026-12-10 14:00:00',
            'ongkir' => 0,
            'total_bayar' => 130000,
            'metode_bayar' => Pesanan::METODE_BAYAR_NON_TUNAI,
            'batas_bayar' => now()->addHours(2),
            'status_bayar' => Pesanan::BAYAR_MENUNGGU,
            'bukti_bayar' => 'bukti/tes.png',
            'status_pesanan' => Pesanan::PESANAN_BARU,
        ], $ubah));
    }

    public function test_pesan_sukses_verifikasi_tampil_sekali(): void
    {
        $pesanan = $this->buatPesanan();

        $html = $this->followingRedirects()
            ->post("/admin/pesanan/{$pesanan->kode_pesanan}/verifikasi/setuju")
            ->getContent();

        $this->assertSame(1, substr_count($html, 'Pembayaran diverifikasi. Pesanan ditandai lunas.'));
    }

    public function test_pesan_sukses_ubah_status_tampil_sekali(): void
    {
        $pesanan = $this->buatPesanan(['status_bayar' => Pesanan::BAYAR_LUNAS]);

        $html = $this->followingRedirects()
            ->post("/admin/pesanan/{$pesanan->kode_pesanan}/status", ['status_pesanan' => 'diproses'])
            ->getContent();

        $this->assertSame(1, substr_count($html, 'Status pesanan diperbarui.'));
    }

    public function test_pesan_error_validasi_tampil_sekali(): void
    {
        $pesanan = $this->buatPesanan();

        $html = $this->from("/admin/pesanan/{$pesanan->kode_pesanan}")
            ->followingRedirects()
            ->post("/admin/pesanan/{$pesanan->kode_pesanan}/verifikasi/tolak", ['alasan_tolak' => ''])
            ->getContent();

        $this->assertSame(1, substr_count($html, 'Alasan penolakan wajib diisi.'));
    }
}
