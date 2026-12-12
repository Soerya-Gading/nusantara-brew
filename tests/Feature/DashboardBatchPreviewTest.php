<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesDemoOrder;
use Tests\TestCase;

class DashboardBatchPreviewTest extends TestCase
{
    use CreatesDemoOrder;
    use RefreshDatabase;

    public function test_owner_pages_render_real_data_and_active_forms(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'hendra@google.com')->firstOrFail();

        $this->actingAs($owner)
            ->get('/owner/kategori')
            ->assertOk()
            ->assertSee('Kategori menu')
            ->assertSee('Minuman Kopi')
            ->assertSee('Tambah kategori')
            ->assertSee(route('owner.categories.store'), false);

        $this->actingAs($owner)
            ->get('/owner/toko')
            ->assertOk()
            ->assertSee('Profil kedai')
            ->assertSee('Menerima pesanan')
            ->assertSee('Jl. Braga No. 42, Bandung')
            ->assertSee(route('owner.shop.update'), false)
            ->assertSee(route('owner.shop.acceptance'), false);

        $staff = $this->makeStaff();
        $staff->update(['name' => 'Andi Pratama']);

        $this->actingAs($owner)
            ->get('/owner/staf')
            ->assertOk()
            ->assertSee('Penugasan staf')
            ->assertSee('Andi Pratama')
            ->assertSee(route('owner.staff.assign'), false);

        $this->actingAs($owner)
            ->get('/owner/laporan')
            ->assertOk()
            ->assertSee('Laporan penjualan')
            ->assertSee('Omzet pesanan selesai')
            ->assertSee('Bukan laba');
    }

    public function test_staff_queue_and_history_pages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staff = $this->makeStaff();
        $staff->update(['name' => 'Andi Pratama']);

        $this->actingAs($staff)
            ->get('/staf')
            ->assertOk()
            ->assertSee('Antrean pesanan')
            ->assertSee('Kopi Lembur Bandung')
            ->assertSee('Andi Pratama');

        $this->actingAs($staff)
            ->get('/staf/riwayat')
            ->assertOk()
            ->assertSee('Riwayat pesanan');
    }

    public function test_admin_pages_render_real_data_and_active_forms(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'putra@gmail.com')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Ringkasan platform')
            ->assertSee('Menunggu persetujuan')
            ->assertSee('Gayo &amp; Co Coffee House', false);

        $this->actingAs($admin)
            ->get('/admin/toko')
            ->assertOk()
            ->assertSee('Persetujuan kedai')
            ->assertSee('Gayo &amp; Co Coffee House', false)
            ->assertSee('Aktifkan');

        $this->actingAs($admin)
            ->get('/admin/pengguna')
            ->assertOk()
            ->assertSee('Manajemen pengguna')
            ->assertSee('Buat akun owner, staf, atau admin')
            ->assertSee('Hendra Wijaya')
            ->assertSee(route('admin.users.store'), false);
    }

    public function test_guest_is_redirected_from_dashboard_routes(): void
    {
        foreach (['/owner/kategori', '/owner/toko', '/owner/staf', '/owner/laporan', '/staf', '/staf/riwayat', '/admin', '/admin/toko', '/admin/pengguna'] as $url) {
            $this->get($url)->assertRedirect('/masuk');
        }
    }
}
