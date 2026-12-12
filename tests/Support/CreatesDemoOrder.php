<?php

namespace Tests\Support;

use App\Models\CoffeeShop;
use App\Models\CoffeeShopStaff;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;

trait CreatesDemoOrder
{
    protected function makeCustomer(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ], $attributes));
    }

    protected function makeStaff(?CoffeeShop $shop = null): User
    {
        $staff = User::factory()->create([
            'role' => User::ROLE_STAFF,
            'is_active' => true,
        ]);

        $shop ??= CoffeeShop::where('status', 'active')->orderBy('id')->firstOrFail();

        CoffeeShopStaff::create([
            'coffee_shop_id' => $shop->id,
            'user_id' => $staff->id,
            'created_at' => now(),
        ]);

        return $staff;
    }

    protected function makeOrder(User $customer, array $attributes = []): Order
    {
        $shop = CoffeeShop::where('status', 'active')->orderBy('id')->firstOrFail();
        $menu = Menu::where('coffee_shop_id', $shop->id)->orderBy('id')->firstOrFail();

        $order = Order::create(array_merge([
            'order_code' => 'NB-TEST-'.strtoupper(substr(uniqid(), -6)),
            'user_id' => $customer->id,
            'coffee_shop_id' => $shop->id,
            'cart_id' => 1,
            'cart_version' => 1,
            'shop_name_snapshot' => $shop->name,
            'shop_address_snapshot' => $shop->address,
            'customer_name_snapshot' => $customer->name,
            'customer_phone_snapshot' => $customer->phone ?? '081200000000',
            'fulfillment_type' => Order::FULFILLMENT_PICKUP,
            'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_method' => Order::METHOD_QRIS,
            'payment_status' => Order::PAYMENT_PENDING,
            'total_amount' => $menu->price,
            'expires_at' => now()->addMinutes(15),
        ], $attributes));

        OrderItem::create([
            'order_id' => $order->id,
            'menu_id' => $menu->id,
            'menu_name_snapshot' => $menu->name,
            'unit_price' => $menu->price,
            'quantity' => 1,
            'line_total' => $menu->price,
        ]);

        return $order;
    }
}
