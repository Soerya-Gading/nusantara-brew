<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\CoffeeShop;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\Support\CreatesDemoOrder;
use Tests\TestCase;

class AuditFixesTest extends TestCase
{
    use CreatesDemoOrder;
    use RefreshDatabase;

    private User $owner;

    private CoffeeShop $shop;

    private Menu $menu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        $this->owner = User::where('email', 'hendra@google.com')->firstOrFail();
        $this->shop = CoffeeShop::where('slug', 'kopi-lembur-bandung')->firstOrFail();
        $this->menu = Menu::where('name', 'Cold Brew Flores')->firstOrFail();
    }

    public function test_checkout_succeeds_after_customer_reviews_changed_price(): void
    {
        $customer = $this->makeCustomer();
        $this->addToCart($customer, 2);
        $this->menu->update(['price' => 40000]);

        $this->checkout($customer)->assertRedirect(route('cart.index'))->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, $this->menu->fresh()->stock);
        $this->assertSame(40000, $customer->cart->items()->firstOrFail()->unit_price_seen);

        $this->checkout($customer)->assertSessionHasNoErrors();

        $this->assertSame(80000, Order::where('user_id', $customer->id)->sole()->total_amount);
    }

    public function test_resubmitting_the_same_checkout_returns_the_existing_order(): void
    {
        $customer = $this->makeCustomer();
        $this->addToCart($customer);
        $version = $customer->cart()->firstOrFail()->version;

        $this->actingAs($customer)->get(route('checkout.index'))
            ->assertSee('name="cart_version" value="'.$version.'"', false);

        $first = $this->checkout($customer, ['cart_version' => $version]);
        $second = $this->checkout($customer, ['cart_version' => $version]);

        $order = Order::where('user_id', $customer->id)->sole();
        $first->assertRedirect(route('orders.show', ['order_code' => $order->order_code]));
        $second->assertRedirect(route('orders.show', ['order_code' => $order->order_code]));
        $this->assertSame(9, $this->menu->fresh()->stock);
    }

    public function test_checkout_with_stale_cart_version_is_rejected(): void
    {
        $customer = $this->makeCustomer();
        $this->addToCart($customer);
        $staleVersion = $customer->cart()->firstOrFail()->version;
        $this->addToCart($customer);

        $this->checkout($customer, ['cart_version' => $staleVersion])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_releases_stock_held_by_expired_orders(): void
    {
        $this->expiredOrderHoldingLastPortion();
        $customer = $this->makeCustomer();
        $cart = Cart::create(['user_id' => $customer->id, 'coffee_shop_id' => $this->shop->id, 'version' => 2]);
        $cart->items()->create(['menu_id' => $this->menu->id, 'quantity' => 1, 'unit_price_seen' => $this->menu->price]);

        $this->checkout($customer)->assertSessionHasNoErrors();

        $this->assertSame(Order::STATUS_PENDING_PAYMENT, Order::where('user_id', $customer->id)->sole()->status);
        $this->assertSame(0, $this->menu->fresh()->stock);
    }

    public function test_shop_page_releases_expired_stock_of_that_shop_without_scheduler(): void
    {
        $expired = $this->expiredOrderHoldingLastPortion();

        $this->get('/toko/tanah-kopi-nusantara')->assertOk();
        $this->assertSame(0, $this->menu->fresh()->stock);

        $this->get('/toko/kopi-lembur-bandung')->assertOk();
        $this->assertSame(1, $this->menu->fresh()->stock);
        $this->assertSame(Order::STATUS_CANCELLED, $expired->fresh()->status);
    }

    public function test_owner_can_finish_a_processing_order_from_the_queue(): void
    {
        $order = $this->makeOrder($this->makeCustomer(), [
            'status' => Order::STATUS_PROCESSING,
            'payment_status' => Order::PAYMENT_PAID,
        ]);

        $this->actingAs($this->owner)->get(route('owner.orders'))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('Tandai siap');
    }

    public function test_staff_sees_cash_confirmation_only_for_cash_orders(): void
    {
        $customer = $this->makeCustomer();
        $cash = $this->makeOrder($customer, ['payment_method' => Order::METHOD_CASH]);
        $qris = $this->makeOrder($customer, ['cart_version' => 2]);

        foreach ([[$this->makeStaff(), 'staff.queue'], [$this->owner, 'owner.orders']] as [$user, $route]) {
            $this->actingAs($user)->get(route($route))
                ->assertOk()
                ->assertSee($qris->order_code)
                ->assertSee(route('orders.payment', $cash), false)
                ->assertDontSee(route('orders.payment', $qris), false);
        }
    }

    public function test_new_owner_can_submit_a_pending_shop_once(): void
    {
        $newOwner = User::factory()->create(['role' => User::ROLE_OWNER, 'is_active' => true]);
        $payload = ['name' => 'Kopi Lembur Bandung', 'address' => 'Jl. Asia Afrika No. 1', 'status' => 'active'];

        $this->actingAs($newOwner)->get(route('owner.dashboard'))->assertRedirect(route('owner.shop.create'));
        $this->actingAs($newOwner)->get(route('owner.shop.create'))->assertOk()->assertSee('Kirim pengajuan');

        $this->actingAs($newOwner)->post(route('owner.shop.store'), $payload)->assertRedirect(route('owner.shop'));
        $this->actingAs($newOwner)->post(route('owner.shop.store'), $payload)->assertRedirect(route('owner.shop'));

        $shop = $newOwner->coffeeShops()->sole();
        $this->assertSame('pending', $shop->status);
        $this->assertFalse($shop->is_accepting_orders);
        $this->assertNotSame('kopi-lembur-bandung', $shop->slug);
        $this->actingAs($newOwner)->get(route('owner.dashboard'))->assertOk();
    }

    public function test_only_owners_can_submit_a_shop(): void
    {
        $this->actingAs($this->makeCustomer())
            ->post(route('owner.shop.store'), ['name' => 'Kedai', 'address' => 'Alamat'])
            ->assertForbidden();
    }

    public function test_deactivated_customer_cannot_keep_using_an_existing_session(): void
    {
        $customer = $this->makeCustomer();
        $this->actingAs($customer)->get(route('cart.index'))->assertOk();

        $customer->update(['is_active' => false]);

        $this->get(route('cart.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_rejected_order_actions_redirect_with_a_message(): void
    {
        $customer = $this->makeCustomer();
        $completed = $this->makeOrder($customer, [
            'status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_PAID,
        ]);
        $qris = $this->makeOrder($customer, ['cart_version' => 2]);

        $this->actingAs($this->owner)->patch(route('orders.status', $completed))
            ->assertRedirect()->assertSessionHasErrors('order');
        $this->actingAs($this->owner)->patch(route('orders.payment', $qris))
            ->assertRedirect()->assertSessionHasErrors('order');
        $this->actingAs($customer)->post(route('orders.cancel', $completed))
            ->assertRedirect(route('orders.show', ['order_code' => $completed->order_code]))
            ->assertSessionHasErrors('order');

        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $qris->fresh()->status);
    }

    public function test_updating_cart_beyond_stock_returns_to_cart_with_a_message(): void
    {
        $customer = $this->makeCustomer();
        $this->addToCart($customer);
        $item = $customer->cart()->firstOrFail()->items()->firstOrFail();

        $this->actingAs($customer)->patch(route('cart.items.update', $item->id), ['quantity' => 50])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('cart');

        $this->assertSame(1, $item->fresh()->quantity);
    }

    public function test_shop_operator_cancels_without_seeing_customer_payment_button(): void
    {
        $order = $this->makeOrder($this->makeCustomer());

        $this->actingAs($this->owner)->get(route('orders.show', ['order_code' => $order->order_code]))
            ->assertOk()
            ->assertDontSee(route('orders.pay', $order), false)
            ->assertSee(route('orders.cancel', $order), false);

        $this->actingAs($this->owner)->post(route('orders.cancel', $order))->assertSessionHasNoErrors();

        $this->assertSame('Dibatalkan oleh petugas kedai', $order->fresh()->cancellation_reason);
    }

    public function test_admin_cannot_cancel_shop_orders(): void
    {
        $order = $this->makeOrder($this->makeCustomer());
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        $this->actingAs($admin)->post(route('orders.cancel', $order))->assertForbidden();

        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->fresh()->status);
    }

    public function test_pos_orders_do_not_collide_and_store_customer_phone(): void
    {
        $staff = $this->makeStaff();
        $staff->update(['phone' => '0899999999']);
        $payload = [
            'customer_name' => 'Walk-in',
            'fulfillment_type' => 'pickup',
            'payment_method' => 'cash',
            'items' => [['menu_id' => $this->menu->id, 'quantity' => 1]],
        ];

        $this->actingAs($staff)->post(route('pos.store'), $payload)->assertSessionHasNoErrors();
        $this->actingAs($staff)->post(route('pos.store'), [...$payload, 'customer_phone' => '0812000'])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            ['-', '0812000'],
            Order::orderBy('id')->pluck('customer_phone_snapshot')->all()
        );
    }

    public function test_report_rejects_invalid_periods(): void
    {
        foreach (['from=bukan-tanggal', 'from[]=2026-01-01', 'from=2026-02-01&to=2026-01-01'] as $query) {
            $this->actingAs($this->owner)->get('/owner/laporan?'.$query)
                ->assertRedirect(route('owner.reports'))
                ->assertSessionHasErrors();
        }

        $this->actingAs($this->owner)->get('/owner/laporan?from=2026-01-01&to=2026-01-31')->assertOk();
    }

    public function test_menus_of_inactive_categories_are_hidden_from_the_catalog(): void
    {
        Category::whereKey($this->menu->category_id)->update(['is_active' => false]);

        $this->get('/toko/kopi-lembur-bandung')
            ->assertOk()
            ->assertDontSee('Cold Brew Flores')
            ->assertSee('Croissant Mentega');
    }

    public function test_owner_can_archive_and_restore_a_menu(): void
    {
        $this->actingAs($this->owner)->patch(route('owner.menu.archive', $this->menu), ['is_active' => 0])->assertRedirect();

        $this->get('/toko/kopi-lembur-bandung')->assertDontSee('Cold Brew Flores');
        $this->get(route('owner.menu'))->assertDontSee('Cold Brew Flores');
        $this->get(route('owner.menu', ['status' => 'archived']))->assertSee('Cold Brew Flores')->assertSee('Pulihkan');

        $this->patch(route('owner.menu.archive', $this->menu), ['is_active' => 1])->assertRedirect();
        $this->assertTrue($this->menu->fresh()->is_active);
    }

    public function test_owner_cannot_archive_another_shops_menu(): void
    {
        $otherMenu = Menu::where('name', 'Pour-Over Gayo')->firstOrFail();

        $this->actingAs($this->owner)->patch(route('owner.menu.archive', $otherMenu), ['is_active' => 0])->assertForbidden();

        $this->assertTrue($otherMenu->fresh()->is_active);
    }

    public function test_admin_accounts_cannot_be_deactivated(): void
    {
        [$admin, $otherAdmin] = User::where('role', User::ROLE_ADMIN)->orderBy('id')->take(2)->get();

        foreach ([$admin, $otherAdmin] as $target) {
            $this->actingAs($admin)->patch(route('admin.users.status', $target), ['is_active' => 0])
                ->assertSessionHasErrors('user');
            $this->assertTrue($target->fresh()->is_active);
        }
    }

    public function test_admin_must_set_a_password_and_can_store_phone_for_new_accounts(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $payload = ['name' => 'Staf Baru', 'email' => 'staf.baru@example.test', 'role' => 'staff', 'phone' => '0812345'];

        $this->actingAs($admin)->post(route('admin.users.store'), $payload)->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'staf.baru@example.test']);

        $this->actingAs($admin)->post(route('admin.users.store'), [...$payload, 'password' => 'rahasia123'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'staf.baru@example.test', 'phone' => '0812345']);
    }

    public function test_admin_can_create_another_admin_who_can_log_in(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Admin Baru',
            'email' => 'admin.baru@example.test',
            'role' => 'admin',
            'password' => 'rahasia123',
        ])->assertRedirect(route('admin.users'))->assertSessionHasNoErrors();

        $this->post(route('logout'));
        $this->post(route('login.attempt'), ['email' => 'admin.baru@example.test', 'password' => 'rahasia123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.users'))->assertOk();
    }

    public function test_non_admins_cannot_create_admin_accounts(): void
    {
        foreach ([$this->makeCustomer(), $this->makeStaff(), $this->owner] as $user) {
            $this->actingAs($user)->post(route('admin.users.store'), [
                'name' => 'Penyusup',
                'email' => 'penyusup@example.test',
                'role' => 'admin',
                'password' => 'rahasia123',
            ])->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['email' => 'penyusup@example.test']);
    }

    public function test_owner_staff_page_does_not_reveal_unassigned_or_other_shop_staff(): void
    {
        $unassigned = User::factory()->create(['role' => User::ROLE_STAFF]);
        $otherStaff = $this->makeStaff(CoffeeShop::where('slug', 'tanah-kopi-nusantara')->firstOrFail());

        $this->actingAs($this->owner)->get(route('owner.staff'))
            ->assertOk()
            ->assertDontSee($unassigned->email)
            ->assertDontSee($otherStaff->email);

        $messages = [];
        foreach ([$otherStaff->email, 'tidak.ada@example.test'] as $email) {
            $this->actingAs($this->owner)->post(route('owner.staff.assign'), ['email' => $email])
                ->assertSessionHasErrors('email');
            $messages[] = session('errors')->first('email');
        }

        $this->assertSame($messages[0], $messages[1]);
    }

    public function test_owner_dashboard_counts_only_orders_completed_today_in_jakarta(): void
    {
        $this->travelTo(Carbon::parse('2026-12-12 10:00', 'Asia/Jakarta'));
        $customer = $this->makeCustomer();
        $completedAt = ['2026-12-11 23:59', '2026-12-12 00:01', '2026-12-12 09:00'];

        foreach ($completedAt as $index => $time) {
            $this->makeOrder($customer, [
                'coffee_shop_id' => $this->shop->id,
                'status' => Order::STATUS_COMPLETED,
                'payment_status' => Order::PAYMENT_PAID,
                'cart_version' => $index + 1,
                'completed_at' => Carbon::parse($time, 'Asia/Jakarta')->utc(),
            ]);
        }

        $this->actingAs($this->owner)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['completed_orders'] === 2);
    }

    public function test_pages_use_https_links_behind_the_hosting_proxy(): void
    {
        $this->get('/masuk', ['X-Forwarded-Proto' => 'https'])
            ->assertOk()
            ->assertSee('action="https://', false)
            ->assertDontSee('href="http://', false);
    }

    public function test_production_seeding_requires_a_private_demo_password(): void
    {
        Menu::query()->delete();
        Category::query()->delete();
        CoffeeShop::query()->delete();
        User::query()->delete();
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.demo_password' => null]);

        $this->expectException(RuntimeException::class);

        (new DatabaseSeeder)->run();
    }

    public function test_seeding_twice_keeps_existing_data(): void
    {
        $users = User::count();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($users, User::count());
    }

    public function test_local_environment_does_not_fall_back_to_stub_shops(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        CoffeeShop::query()->update(['status' => 'inactive']);

        $this->get('/')->assertOk()->assertDontSee('Kopi Lembur Bandung');
        $this->get('/toko/kopi-lembur-bandung')->assertNotFound();
    }

    private function addToCart(User $customer, int $quantity = 1): void
    {
        $this->actingAs($customer)
            ->post(route('cart.items.store'), ['menu_id' => $this->menu->id, 'quantity' => $quantity])
            ->assertSessionHasNoErrors();
    }

    private function checkout(User $customer, array $overrides = []): TestResponse
    {
        return $this->actingAs($customer)->post(route('checkout.store'), [
            'fulfillment_type' => 'pickup',
            'customer_name' => 'Budi',
            'customer_phone' => '081234567890',
            'payment_method' => 'qris_simulation',
            ...$overrides,
        ]);
    }

    private function expiredOrderHoldingLastPortion(): Order
    {
        $this->menu->update(['stock' => 0]);

        return $this->makeOrder($this->makeCustomer(), ['cart_id' => 999, 'expires_at' => now()->subMinute()]);
    }
}
