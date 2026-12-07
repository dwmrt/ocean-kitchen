<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\PeriodePo;
use App\Models\Pesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDaftarPesananTest extends TestCase
{
    use RefreshDatabase;

    private int $urut = 0;

    private function masukSebagaiAdmin(): void
    {
        $admin = Admin::forceCreate([
            'nama' => 'Admin Tes',
            'username' => 'admintes',
            'password' => bcrypt('rahasia12345'),
        ]);

        $this->actingAs($admin, 'admin');
    }

    private function buatPeriode(string $nama = 'PO Tes'): PeriodePo
    {
        return PeriodePo::create([
            'nama_periode' => $nama,
            'tanggal_buka' => '2026-11-17',
            'tanggal_tutup' => '2026-11-22',
            'tanggal_terima' => '2026-11-27',
            'status' => PeriodePo::STATUS_AKTIF,
        ]);
    }

    private function buatPesanan(PeriodePo $po, string $nama, array $ubah = []): Pesanan
    {
        $this->urut++;

        return Pesanan::create(array_merge([
            'kode_pesanan' => 'OK-TES'.str_pad((string) $this->urut, 5, '0', STR_PAD_LEFT),
            'id_po' => $po->id_po,
            'nama_pelanggan' => $nama,
            'no_hp' => '081234567890',
            'metode_terima' => Pesanan::METODE_AMBIL,
            'jadwal_terima' => '2026-11-27 14:00:00',
            'ongkir' => 0,
            'total_bayar' => 130000,
            'metode_bayar' => Pesanan::METODE_BAYAR_NON_TUNAI,
            'status_bayar' => Pesanan::BAYAR_BELUM,
            'status_pesanan' => Pesanan::PESANAN_BARU,
        ], $ubah));
    }

    public function test_tamu_dialihkan_ke_halaman_login(): void
    {
        $this->get('/admin/pesanan')->assertRedirect(route('admin.login'));
    }

    public function test_admin_melihat_daftar_pesanan(): void
    {
        $this->masukSebagaiAdmin();
        $po = $this->buatPeriode();
        $a = $this->buatPesanan($po, 'Budi Santoso');
        $this->buatPesanan($po, 'Citra Lestari');

        $this->get('/admin/pesanan')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Citra Lestari')
            ->assertSee($a->kode_pesanan)
            ->assertSee('Rp 130.000');
    }

    public function test_daftar_kosong_menampilkan_pesan(): void
    {
        $this->masukSebagaiAdmin();

        $this->get('/admin/pesanan')->assertOk()->assertSee('Belum ada pesanan yang cocok.');
    }

    public function test_filter_status_bayar(): void
    {
        $this->masukSebagaiAdmin();
        $po = $this->buatPeriode();
        $this->buatPesanan($po, 'Budi Santoso', ['status_bayar' => Pesanan::BAYAR_LUNAS]);
        $this->buatPesanan($po, 'Citra Lestari');

        $this->get('/admin/pesanan?bayar=lunas')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Citra Lestari');
    }

    public function test_filter_status_pesanan(): void
    {
        $this->masukSebagaiAdmin();
        $po = $this->buatPeriode();
        $this->buatPesanan($po, 'Budi Santoso', ['status_pesanan' => Pesanan::PESANAN_SELESAI]);
        $this->buatPesanan($po, 'Citra Lestari');

        $this->get('/admin/pesanan?status=selesai')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Citra Lestari');
    }

    public function test_filter_periode_po(): void
    {
        $this->masukSebagaiAdmin();
        $po1 = $this->buatPeriode('PO Satu');
        $po2 = $this->buatPeriode('PO Dua');
        $this->buatPesanan($po1, 'Budi Santoso');
        $this->buatPesanan($po2, 'Citra Lestari');

        $this->get('/admin/pesanan?po='.$po2->id_po)
            ->assertSee('Citra Lestari')
            ->assertDontSee('Budi Santoso');
    }

    public function test_cari_berdasarkan_nama_atau_kode(): void
    {
        $this->masukSebagaiAdmin();
        $po = $this->buatPeriode();
        $a = $this->buatPesanan($po, 'Budi Santoso');
        $this->buatPesanan($po, 'Citra Lestari');

        $this->get('/admin/pesanan?q=budi')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Citra Lestari');

        $this->get('/admin/pesanan?q='.$a->kode_pesanan)
            ->assertSee('Budi Santoso')
            ->assertDontSee('Citra Lestari');
    }

    public function test_karakter_persen_pada_pencarian_bukan_wildcard(): void
    {
        $this->masukSebagaiAdmin();
        $this->buatPesanan($this->buatPeriode(), 'Budi Santoso');

        $this->get('/admin/pesanan?q=%25')->assertOk()->assertDontSee('Budi Santoso');
    }

    public function test_nilai_filter_tidak_valid_diabaikan(): void
    {
        $this->masukSebagaiAdmin();
        $this->buatPesanan($this->buatPeriode(), 'Budi Santoso');

        $this->get('/admin/pesanan?bayar=ngawur&status=ngawur&po=abc')
            ->assertOk()
            ->assertSee('Budi Santoso');

        $this->get('/admin/pesanan?q[]=x&po[]=1')->assertOk()->assertSee('Budi Santoso');
    }

    public function test_daftar_dibagi_per_halaman(): void
    {
        $this->masukSebagaiAdmin();
        $po = $this->buatPeriode();

        for ($i = 1; $i <= 16; $i++) {
            $this->buatPesanan($po, 'Pelanggan Nomor '.$i);
        }

        $this->get('/admin/pesanan')->assertSee('Halaman 1 dari 2');
    }
}
