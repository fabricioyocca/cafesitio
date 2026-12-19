<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function adminPages(): array
    {
        return [
            'escritorio' => ['/admin'],
            'carta' => ['/admin/carta'],
            'nuevo producto' => ['/admin/carta/create'],
            'categorías' => ['/admin/categorias'],
            'novedades' => ['/admin/novedades'],
            'galería' => ['/admin/galeria'],
            'secciones' => ['/admin/secciones'],
            'newsletter' => ['/admin/newsletter'],
            'ajustes' => ['/admin/ajustes'],
        ];
    }

    #[DataProvider('adminPages')]
    public function test_guests_are_redirected_to_the_login(string $url): void
    {
        $this->get($url)->assertRedirect('/admin/login');
    }

    #[DataProvider('adminPages')]
    public function test_users_who_are_not_admins_are_forbidden(string $url): void
    {
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    }

    #[DataProvider('adminPages')]
    public function test_admins_can_open_every_page(string $url): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->get($url)->assertOk();
    }

    public function test_login_page_is_in_spanish(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Entre a su cuenta');
    }

    public function test_is_admin_cannot_be_mass_assigned(): void
    {
        $user = User::query()->create([
            'name' => 'Intruso',
            'email' => 'intruso@ejemplo.com',
            'password' => 'secreto-123456',
            'is_admin' => true,
        ]);

        $this->assertFalse($user->refresh()->is_admin);
    }
}
