<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerMenuPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_page_lists_items_with_stock_and_restock_form(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'hendra@nusantarabrew.test')->firstOrFail();

        $this->actingAs($owner)
            ->get('/owner/menu?q=cold')
            ->assertOk()
            ->assertSee('Katalog & stok')
            ->assertSee('Cold Brew Flores')
            ->assertSee('Tambah stok')
            ->assertSee('min="1"', false)
            ->assertSee('assets/img/menus/cold-brew.svg', false)
            ->assertSee('menu-table-thumb', false)
            ->assertDontSee('localStorage');
    }

    public function test_guest_cannot_access_owner_menu(): void
    {
        $this->get('/owner/menu')->assertRedirect('/masuk');
    }
}
