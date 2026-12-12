<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerDashboardPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_dashboard_renders_metrics_queue_and_signed_in_identity(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::where('email', 'hendra@nusantarabrew.test')->firstOrFail();

        $this->actingAs($owner)
            ->get('/owner')
            ->assertOk()
            ->assertSee('Ringkasan')
            ->assertSee('Kopi Lembur Bandung')
            ->assertSee('Pesanan selesai hari ini')
            ->assertSee('Omzet pesanan selesai')
            ->assertSee('Keluar')
            ->assertDontSee('MODE DEMO')
            ->assertDontSee('Pusat Demo')
            ->assertDontSee('Ganti Peran');
    }

    public function test_guest_and_non_owner_cannot_access_owner_dashboard(): void
    {
        $this->get('/owner')->assertRedirect('/masuk');

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);
        $this->actingAs($customer)->get('/owner')->assertForbidden();
    }
}
