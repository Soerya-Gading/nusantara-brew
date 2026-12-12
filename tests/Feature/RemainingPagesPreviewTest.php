<?php

namespace Tests\Feature;

use App\Models\Order;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesDemoOrder;
use Tests\TestCase;

class RemainingPagesPreviewTest extends TestCase
{
    use CreatesDemoOrder;
    use RefreshDatabase;

    public function test_customer_order_history_lists_orders_with_status(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = $this->makeCustomer();
        $this->makeOrder($customer, [
            'status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_PAID,
            'paid_at' => now(),
            'completed_at' => now(),
        ]);

        $this->actingAs($customer)
            ->get('/riwayat')
            ->assertOk()
            ->assertSee('Riwayat pesanan')
            ->assertSee('Lihat detail');
    }

    public function test_cashier_pos_has_menu_search_and_cart_panel(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staff = $this->makeStaff();
        $staff->update(['name' => 'Andi Pratama']);

        $this->actingAs($staff)
            ->get('/kasir')
            ->assertOk()
            ->assertSee('Kasir')
            ->assertSee('Cari menu')
            ->assertSee('Cold Brew Flores')
            ->assertSee('Pesanan baru')
            ->assertSee('Tunai')
            ->assertSee(route('pos.store'), false);
    }

    public function test_shop_detail_page_has_menu_dialog(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/toko/kopi-lembur-bandung')->assertOk()
            ->assertSee('dialog', false)
            ->assertSee('data-menu-dialog', false)
            ->assertSee('assets/img/menus/cold-brew.svg', false)
            ->assertSee('menu-card-img', false)
            ->assertSee('Tambah ke keranjang');
    }

    public function test_protected_routes_require_authentication(): void
    {
        $this->get('/riwayat')->assertRedirect('/masuk');
        $this->get('/kasir')->assertRedirect('/masuk');
    }
}
