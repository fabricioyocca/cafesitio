<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('make:admin-user')]
#[Description('Crea (o promueve) un usuario administrador del panel /admin')]
class MakeAdminUser extends Command
{
    /**
     * Ask for the email and password on the console and store the administrator.
     */
    public function handle(): int
    {
        $email = mb_strtolower(trim(text(
            label: 'Email del administrador',
            required: true,
            validate: fn (string $value): ?string => Validator::make(['email' => trim($value)], ['email' => ['email:rfc', 'max:255']])->fails()
                ? 'Ingresá un email válido.'
                : null,
        )));

        $name = text(label: 'Nombre', default: 'Administrador', required: true);

        $password = password(
            label: 'Contraseña (mínimo 12 caracteres)',
            required: true,
            validate: fn (string $value): ?string => Validator::make(['password' => $value], ['password' => [Password::min(12)->letters()->numbers()]])->fails()
                ? 'La contraseña debe tener al menos 12 caracteres, con letras y números.'
                : null,
        );

        $confirmation = password(label: 'Repetí la contraseña', required: true);

        if (! hash_equals($password, $confirmation)) {
            $this->components->error('Las contraseñas no coinciden.');

            return self::FAILURE;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $isNew = ! $user->exists;
        $user->fill(['name' => $name, 'password' => $password])->forceFill(['is_admin' => true])->save();

        $this->components->info($isNew
            ? "Administrador {$email} creado. Ingresá en ".url('/admin')
            : "El usuario {$email} ahora es administrador y su contraseña fue actualizada.");

        return self::SUCCESS;
    }
}
