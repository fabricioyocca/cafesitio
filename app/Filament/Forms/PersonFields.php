<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\TextInput;
use Illuminate\Validation\Rules\Password;

/**
 * Data somebody needs to enter the panel with their own user.
 */
class PersonFields
{
    public static function name(): TextInput
    {
        return TextInput::make('name')->label('Nombre')->required()->maxLength(80);
    }

    public static function email(): TextInput
    {
        return TextInput::make('email')
            ->label('Email')
            ->helperText('Con este email entra al panel.')
            ->email()
            ->required()
            ->maxLength(255)
            ->mutateStateForValidationUsing(self::normalizeEmail(...))
            ->dehydrateStateUsing(self::normalizeEmail(...));
    }

    public static function password(): TextInput
    {
        return TextInput::make('password')
            ->label('Contraseña')
            ->password()
            ->revealable()
            ->autocomplete('new-password')
            ->rule(Password::min(12)->letters()->numbers())
            ->required()
            ->helperText('Al menos 12 caracteres, con letras y números.');
    }

    private static function normalizeEmail(?string $state): string
    {
        return mb_strtolower(trim((string) $state));
    }
}
