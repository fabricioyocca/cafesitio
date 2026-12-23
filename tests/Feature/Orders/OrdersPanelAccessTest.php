<?php

namespace Tests\Feature\Orders;

use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class OrdersPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['/pedidos'])]
    #[TestWith(['/pedidos/mesas'])]
    public function test_visitors_are_redirected_to_the_login(string $url): void
    {
        $this->get($url)->assertRedirect('/pedidos/login');
    }

    #[TestWith(['/pedidos'])]
    #[TestWith(['/pedidos/mesas'])]
    public function test_users_without_a_role_are_forbidden(string $url): void
    {
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    }

    #[TestWith([StaffRole::Kitchen, 403])]
    #[TestWith([StaffRole::Waiter, 200])]
    #[TestWith([StaffRole::Cashier, 200])]
    public function test_staff_opens_the_orders_and_only_those_who_serve_open_the_tables(StaffRole $role, int $tablesStatus): void
    {
        $this->actingAs(User::factory()->withRole($role)->create());

        $this->get('/pedidos')->assertOk();
        $this->get('/pedidos/mesas')->assertStatus($tablesStatus);
        $this->get('/admin')->assertForbidden();
    }

    #[TestWith(['/pedidos', 'Administración'])]
    #[TestWith(['/pedidos/mesas', 'Administración'])]
    #[TestWith(['/admin', 'Panel de pedidos'])]
    public function test_administrator_opens_both_panels_and_can_switch(string $url, string $link): void
    {
        $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk()->assertSee($link);
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = User::query()->create(['name' => 'Intruso', 'email' => 'intruso@ejemplo.com', 'password' => 'secreto-123456', 'role' => 'cashier']);

        $this->assertNull($user->refresh()->role);
    }
}
