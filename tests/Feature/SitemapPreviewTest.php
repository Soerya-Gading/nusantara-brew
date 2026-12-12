<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_links_every_page_for_local_dev(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/peta')->assertOk()
            ->assertSee('Peta halaman')
            ->assertSee('/owner/laporan')
            ->assertSee('/kasir')
            ->assertSee('/admin/pengguna')
            ->assertSee('/toko/kopi-lembur-bandung');

        $this->get('/')->assertOk()
            ->assertSee('assets/img/shops/kopi-lembur.svg', false)
            ->assertSee('store-card-img', false);
        $this->get('/toko/kopi-lembur-bandung')->assertOk()
            ->assertSee('assets/img/shops/kopi-lembur.svg', false);
        $this->get('/masuk')->assertOk();
        $this->get('/daftar')->assertOk();

        $admin = User::where('email', 'admin@nusantarabrew.test')->firstOrFail();
        $this->actingAs($admin)->get('/admin/pengguna')->assertOk();
    }

    public function test_sitemap_is_not_available_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->get('/peta')->assertNotFound();
    }
}
