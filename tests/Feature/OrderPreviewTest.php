<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_detail_shows_timeline_payment_notice_for_authorized_customer(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::where('email', 'budi.santoso@mail.test')->firstOrFail();
        $order = Order::where('user_id', $customer->id)->where('status', Order::STATUS_PENDING_PAYMENT)->firstOrFail();

        $this->actingAs($customer)
            ->get('/pesanan?order_code=' . $order->order_code)
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Dalam antrean')
            ->assertSee('Sedang dibuat')
            ->assertSee('Siap')
            ->assertSee('SIMULASI PEMBAYARAN')
            ->assertDontSee('localStorage');
    }

    public function test_receipt_uses_snapshot_and_print_action(): void
    {
        $this->seed(DatabaseSeeder::class);
        $customer = User::where('email', 'budi.santoso@mail.test')->firstOrFail();
        $order = Order::where('user_id', $customer->id)->firstOrFail();

        $this->actingAs($customer)
            ->get('/pesanan/struk?order_code=' . $order->order_code)
            ->assertOk()
            ->assertSee('Struk Pesanan')
            ->assertSee($order->order_code)
            ->assertSee('window.print()', false);
    }

    public function test_order_routes_require_authentication_and_enforce_ownership(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->get('/pesanan')->assertRedirect('/masuk');
        $this->get('/pesanan/struk')->assertRedirect('/masuk');

        $budi = User::where('email', 'budi.santoso@mail.test')->firstOrFail();
        $siti = User::where('email', 'siti.rahma@mail.test')->firstOrFail();
        $budiOrder = Order::where('user_id', $budi->id)->firstOrFail();

        $this->actingAs($siti)
            ->get('/pesanan?order_code=' . $budiOrder->order_code)
            ->assertForbidden();
    }
}
