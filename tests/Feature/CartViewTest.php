<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_cart_and_authenticated_customer_sees_empty_state(): void
    {
        $this->get('/keranjang')->assertRedirect('/masuk');

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($customer)
            ->get('/keranjang')
            ->assertOk()
            ->assertSee('Keranjang Anda masih kosong')
            ->assertSee(route('shops.index'), false)
            ->assertDontSee('localStorage')
            ->assertDontSee('Lanjut Checkout');
    }
}
