<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MakeAdminUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_administrator_from_console_input(): void
    {
        $this->artisan('make:admin-user')
            ->expectsQuestion('Email del administrador', 'Duenia@Manina.com')
            ->expectsQuestion('Nombre', 'Dueña')
            ->expectsQuestion('Contraseña (mínimo 12 caracteres)', 'cafe-con-leche-2026')
            ->expectsQuestion('Repetí la contraseña', 'cafe-con-leche-2026')
            ->assertSuccessful();

        $user = User::query()->where('email', 'duenia@manina.com')->firstOrFail();
        $this->assertTrue($user->is_admin);
        $this->assertTrue(Hash::check('cafe-con-leche-2026', $user->password));
    }

    public function test_it_fails_when_passwords_do_not_match(): void
    {
        $this->artisan('make:admin-user')
            ->expectsQuestion('Email del administrador', 'admin@manina.com')
            ->expectsQuestion('Nombre', 'Admin')
            ->expectsQuestion('Contraseña (mínimo 12 caracteres)', 'cafe-con-leche-2026')
            ->expectsQuestion('Repetí la contraseña', 'otra-cosa-2026')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
