<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CoffeeShop;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesDemoOrder;
use Tests\TestCase;

class FullstackPanelAndBugfixTest extends TestCase
{
    use CreatesDemoOrder;
    use RefreshDatabase;

    public function test_expired_qris_payment_cancels_order_and_releases_stock_in_database(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = $this->makeCustomer(['name' => 'Siti Rahma']);
        $menu = Menu::where('name', 'Cold Brew Flores')->firstOrFail();
        $initialStock = $menu->stock;

        $this->actingAs($customer)->post('/keranjang/item', [
            'menu_id' => $menu->id,
            'quantity' => 2,
        ])->assertRedirect('/keranjang');

        $this->actingAs($customer)->post('/checkout', [
            'fulfillment_type' => 'pickup',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
            'payment_method' => 'qris_simulation',
        ])->assertRedirect();

        $order = Order::where('user_id', $customer->id)->latest('id')->firstOrFail();
        $menu->refresh();
        $this->assertSame($initialStock - 2, $menu->stock);

        // Paksa order menjadi kedaluwarsa
        $order->update(['expires_at' => now()->subMinute()]);

        // Simulasi pembayaran harus menolak dengan pesan di halaman pesanan NAMUN pembatalan & pengembalian stok HARUS tersimpan
        $this->actingAs($customer)
            ->post('/pesanan/'.$order->id.'/bayar')
            ->assertRedirect(route('orders.show', ['order_code' => $order->order_code]))
            ->assertSessionHasErrors('order');

        $order->refresh();
        $menu->refresh();
        $this->assertSame(Order::STATUS_CANCELLED, $order->status);
        $this->assertSame(Order::PAYMENT_VOIDED, $order->payment_status);
        $this->assertNotNull($order->stock_released_at);
        $this->assertSame($initialStock, $menu->stock);
    }

    public function test_staff_can_create_cash_pos_order_and_deduct_stock(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staff = $this->makeStaff();
        $menu = Menu::where('name', 'Cold Brew Flores')->firstOrFail();
        $initialStock = $menu->stock;

        $response = $this->actingAs($staff)->post('/kasir', [
            'customer_name' => 'Pelanggan Walk-in',
            'fulfillment_type' => 'dine_in',
            'table_label' => 'B2',
            'payment_method' => 'cash',
            'items' => [
                ['menu_id' => $menu->id, 'quantity' => 3],
            ],
        ]);

        $order = Order::where('customer_name_snapshot', 'Pelanggan Walk-in')->firstOrFail();
        $response->assertRedirect(route('orders.show', ['order_code' => $order->order_code]));

        $this->assertSame(Order::STATUS_QUEUED, $order->status);
        $this->assertSame(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertSame($menu->price * 3, $order->total_amount);

        $menu->refresh();
        $this->assertSame($initialStock - 3, $menu->stock);
    }

    public function test_admin_can_approve_shop_and_manage_users(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'putra@gmail.com')->firstOrFail();
        $pendingShop = CoffeeShop::where('status', 'pending')->firstOrFail();

        $this->actingAs($admin)
            ->patch('/admin/toko/'.$pendingShop->id, ['status' => 'active'])
            ->assertRedirect();

        $this->assertSame('active', $pendingShop->fresh()->status);

        $this->actingAs($admin)
            ->post('/admin/pengguna', [
                'name' => 'Barista Baru',
                'email' => 'barista.baru@nusantarabrew.test',
                'role' => 'staff',
                'password' => 'rahasia123',
            ])
            ->assertRedirect(route('admin.users'));

        $created = User::where('email', 'barista.baru@nusantarabrew.test')->firstOrFail();
        $this->assertSame(User::ROLE_STAFF, $created->role);
        $this->assertTrue($created->is_active);

        $this->actingAs($admin)
            ->patch('/admin/pengguna/'.$created->id, ['is_active' => 0])
            ->assertRedirect();

        $this->assertFalse($created->fresh()->is_active);
    }

    public function test_owner_can_manage_categories_menus_shop_and_staff(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'hendra@google.com')->firstOrFail();
        $shop = CoffeeShop::where('owner_user_id', $owner->id)->firstOrFail();

        $this->actingAs($owner)
            ->post('/owner/kategori', [
                'name' => 'Non Kopi',
                'description' => 'Matcha dan cokelat',
                'sort_order' => 5,
            ])
            ->assertRedirect(route('owner.categories'));

        $category = Category::where('coffee_shop_id', $shop->id)->where('name', 'Non Kopi')->firstOrFail();

        $this->actingAs($owner)
            ->put('/owner/kategori/'.$category->id, [
                'name' => 'Minuman Non Kopi',
                'description' => 'Matcha, cokelat, teh',
                'sort_order' => 4,
                'is_active' => 1,
            ])
            ->assertRedirect(route('owner.categories'));

        $this->assertSame('Minuman Non Kopi', $category->fresh()->name);

        $this->actingAs($owner)
            ->put('/owner/toko', [
                'name' => 'Kopi Lembur Braga',
                'address' => 'Jl. Braga No. 42, Bandung',
                'opening_hours_text' => '07.00–23.00',
                'description' => 'Kedai kopi.',
            ])
            ->assertRedirect(route('owner.shop'));

        $this->assertSame('Kopi Lembur Braga', $shop->fresh()->name);

        $this->actingAs($owner)
            ->put('/owner/toko/penerimaan', ['is_accepting_orders' => 0])
            ->assertRedirect(route('owner.shop'));

        $this->assertFalse($shop->fresh()->is_accepting_orders);

        $candidate = User::factory()->create([
            'name' => 'Rudi Hartono',
            'role' => User::ROLE_STAFF,
            'is_active' => true,
        ]);
        $this->actingAs($owner)
            ->post('/owner/staf', ['email' => $candidate->email])
            ->assertRedirect(route('owner.staff'));

        $this->assertDatabaseHas('coffee_shop_staff', [
            'coffee_shop_id' => $shop->id,
            'user_id' => $candidate->id,
        ]);

        $this->actingAs($owner)
            ->delete('/owner/staf/'.$candidate->id)
            ->assertRedirect(route('owner.staff'));

        $this->assertDatabaseMissing('coffee_shop_staff', [
            'coffee_shop_id' => $shop->id,
            'user_id' => $candidate->id,
        ]);
    }

    public function test_production_home_does_not_leak_stub_shops_when_database_is_empty(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->get('/')->assertOk()
            ->assertDontSee('Kopi Lembur Bandung');
    }
}
