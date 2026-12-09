<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\PeriodePo;
use App\Models\Pesanan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPeriodePoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-10 10:00:00'));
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
            'nama_periode' => 'PO Natal',
            'tanggal_buka' => '2026-12-14',
            'tanggal_tutup' => '2026-12-19',
            'tanggal_terima' => '2026-12-24',
            'status' => 'aktif',
        ], $ubah);
    }

    private function buatPeriode(array $ubah = []): PeriodePo
    {
        return PeriodePo::create($this->data($ubah));
    }

    private function buatPesanan(PeriodePo $po): Pesanan
    {
        return Pesanan::create([
            'kode_pesanan' => 'OK-TES00001',
            'id_po' => $po->id_po,
            'nama_pelanggan' => 'Budi Santoso',
            'no_hp' => '081234567890',
            'metode_terima' => Pesanan::METODE_AMBIL,
            'jadwal_terima' => '2026-12-24 14:00:00',
            'ongkir' => 0,
            'total_bayar' => 130000,
            'metode_bayar' => Pesanan::METODE_BAYAR_COD,
            'status_bayar' => Pesanan::BAYAR_BELUM,
            'status_pesanan' => Pesanan::PESANAN_BARU,
        ]);
    }

    public function test_tamu_dialihkan_ke_halaman_login(): void
    {
        $this->get('/admin/periode-po')->assertRedirect(route('admin.login'));
        $this->get('/admin/periode-po/buat')->assertRedirect(route('admin.login'));
        $this->post('/admin/periode-po', $this->data())->assertRedirect(route('admin.login'));

        $this->assertDatabaseCount('periode_po', 0);
    }

    public function test_admin_melihat_daftar_dan_form(): void
    {
        $this->masukSebagaiAdmin();
        $po = $this->buatPeriode();
        $this->buatPeriode(['nama_periode' => 'PO Lama', 'status' => 'ditutup']);
        $this->buatPesanan($po);

        $this->get('/admin/periode-po')
            ->assertOk()
            ->assertSee('PO Natal')
            ->assertSee('PO Lama')
            ->assertSee('Akan dibuka')
            ->assertSee('Ditutup');

        $this->get('/admin/periode-po/buat')->assertOk()->assertSee('Tambah periode PO');
        $this->get("/admin/periode-po/{$po->id_po}/ubah")->assertOk()->assertSee('PO Natal');
    }

    public function test_tambah_periode(): void
    {
        $this->masukSebagaiAdmin();

        $this->post('/admin/periode-po', $this->data())
            ->assertRedirect(route('admin.periode.index'))
            ->assertSessionHas('status');

        $po = PeriodePo::firstOrFail();
        $this->assertSame('PO Natal', $po->nama_periode);
        $this->assertSame('2026-12-14', $po->tanggal_buka->toDateString());
        $this->assertSame('aktif', $po->status);
    }

    public function test_isian_wajib_dan_format_tanggal(): void
    {
        $this->masukSebagaiAdmin();

        $this->post('/admin/periode-po', [])
            ->assertSessionHasErrors(['nama_periode', 'tanggal_buka', 'tanggal_tutup', 'tanggal_terima', 'status']);
        $this->post('/admin/periode-po', $this->data(['tanggal_buka' => '14/12/2026']))
            ->assertSessionHasErrors('tanggal_buka');
        $this->post('/admin/periode-po', $this->data(['status' => 'ngawur']))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('periode_po', 0);
    }

    public function test_urutan_tanggal_harus_benar(): void
    {
        $this->masukSebagaiAdmin();

        $this->post('/admin/periode-po', $this->data(['tanggal_tutup' => '2026-12-13']))
            ->assertSessionHasErrors('tanggal_tutup');
        $this->post('/admin/periode-po', $this->data(['tanggal_terima' => '2026-12-18']))
            ->assertSessionHasErrors('tanggal_terima');

        $this->assertDatabaseCount('periode_po', 0);
    }

    public function test_periode_aktif_tidak_boleh_bertumpuk_tetapi_periode_ditutup_boleh(): void
    {
        $this->masukSebagaiAdmin();
        $this->buatPeriode();
        $tumpang = ['nama_periode' => 'PO Lain', 'tanggal_buka' => '2026-12-19', 'tanggal_tutup' => '2026-12-25', 'tanggal_terima' => '2026-12-30'];

        $this->post('/admin/periode-po', $this->data($tumpang))->assertSessionHasErrors('tanggal_buka');
        $this->assertDatabaseCount('periode_po', 1);

        $this->post('/admin/periode-po', $this->data($tumpang + ['status' => 'ditutup']))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('periode_po', 2);
    }

    public function test_ubah_periode_tidak_dianggap_bertumpuk_dengan_dirinya_sendiri(): void
    {
        $this->masukSebagaiAdmin();
        $po = $this->buatPeriode();

        $this->put("/admin/periode-po/{$po->id_po}", $this->data(['nama_periode' => 'PO Natal 2026', 'tanggal_tutup' => '2026-12-20']))
            ->assertRedirect(route('admin.periode.index'))
            ->assertSessionHas('status');

        $po->refresh();
        $this->assertSame('PO Natal 2026', $po->nama_periode);
        $this->assertSame('2026-12-20', $po->tanggal_tutup->toDateString());
    }

    public function test_tanggal_terima_terkunci_kalau_sudah_ada_pesanan(): void
    {
        $this->masukSebagaiAdmin();
        $po = $this->buatPeriode();
        $this->buatPesanan($po);

        $this->put("/admin/periode-po/{$po->id_po}", $this->data(['tanggal_terima' => '2026-12-26']))
            ->assertSessionHasErrors('tanggal_terima');
        $this->assertSame('2026-12-24', $po->fresh()->tanggal_terima->toDateString());

        $this->put("/admin/periode-po/{$po->id_po}", $this->data(['nama_periode' => 'PO Natal Baru']))
            ->assertSessionHasNoErrors();
        $this->assertSame('PO Natal Baru', $po->fresh()->nama_periode);
    }

    public function test_mengaktifkan_kembali_periode_yang_bertumpuk_ditolak(): void
    {
        $this->masukSebagaiAdmin();
        $this->buatPeriode();
        $ditutup = $this->buatPeriode(['nama_periode' => 'PO Lama', 'status' => 'ditutup']);

        $this->put("/admin/periode-po/{$ditutup->id_po}", $this->data(['nama_periode' => 'PO Lama', 'status' => 'aktif']))
            ->assertSessionHasErrors('tanggal_buka');

        $this->assertSame('ditutup', $ditutup->fresh()->status);
    }

    public function test_tutup_periode(): void
    {
        $this->masukSebagaiAdmin();
        $po = $this->buatPeriode();

        $this->post("/admin/periode-po/{$po->id_po}/tutup")
            ->assertRedirect(route('admin.periode.index'))
            ->assertSessionHas('status');

        $this->assertSame('ditutup', $po->fresh()->status);
    }

    public function test_hapus_hanya_periode_tanpa_pesanan(): void
    {
        $this->masukSebagaiAdmin();
        $kosong = $this->buatPeriode(['status' => 'ditutup']);
        $terpakai = $this->buatPeriode(['nama_periode' => 'PO Terpakai']);
        $this->buatPesanan($terpakai);

        $this->delete("/admin/periode-po/{$kosong->id_po}")->assertSessionHas('status');
        $this->assertDatabaseMissing('periode_po', ['id_po' => $kosong->id_po]);

        $this->delete("/admin/periode-po/{$terpakai->id_po}")->assertSessionHasErrors('periode');
        $this->assertDatabaseHas('periode_po', ['id_po' => $terpakai->id_po]);
    }

    public function test_periode_tidak_dikenal_menghasilkan_404(): void
    {
        $this->masukSebagaiAdmin();

        $this->get('/admin/periode-po/9999/ubah')->assertNotFound();
        $this->put('/admin/periode-po/9999', $this->data())->assertNotFound();
        $this->post('/admin/periode-po/9999/tutup')->assertNotFound();
        $this->delete('/admin/periode-po/9999')->assertNotFound();
    }
}
