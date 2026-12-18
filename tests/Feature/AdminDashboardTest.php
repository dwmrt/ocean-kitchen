<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_dialihkan_ke_halaman_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_dashboard_memuat_menu_navigasi_admin(): void
    {
        $this->actingAs(Admin::forceCreate([
            'nama' => 'Admin Tes',
            'username' => 'admintes',
            'password' => bcrypt('rahasia12345'),
        ]), 'admin');

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Dashboard Admin')
            ->assertSee('Halo, Admin Tes.')
            ->assertSee(route('admin.pesanan.index'))
            ->assertSee(route('admin.periode.index'))
            ->assertSee(route('admin.produk.index'))
            ->assertSee(route('admin.bahan.index'))
            ->assertSee(route('admin.hpp.index'))
            ->assertSee(route('admin.laporan.index'));
    }
}
