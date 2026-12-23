<?php

namespace App\Filament\Resources\Staff;

use App\Enums\StaffRole;
use App\Filament\Resources\Staff\Pages\ManageStaff;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

/**
 * People who use the orders panel. Administrators are left out on purpose: they are
 * only created or changed with `php artisan make:admin-user`.
 */
class StaffResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Restaurante';

    protected static ?string $navigationLabel = 'Personal';

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'integrante del personal';

    protected static ?string $pluralModelLabel = 'personal';

    protected static ?string $slug = 'personal';

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('is_admin', false);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Nombre')->required()->maxLength(80),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique()
                    ->dehydrateStateUsing(fn (string $state): string => mb_strtolower(trim($state))),
                Select::make('role')
                    ->label('Rol')
                    ->options(StaffRole::class)
                    ->required()
                    ->native(false)
                    ->helperText('Cocina prepara los pedidos. Mozo abre mesas y entrega. Caja además cancela pedidos y cierra mesas.'),
                TextInput::make('password')
                    ->label('Contraseña')
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->rule(Password::min(12)->letters()->numbers())
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation): string => $operation === 'create'
                        ? 'Al menos 12 caracteres, con letras y números.'
                        : 'Dejala vacía para no cambiarla.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('role')->label('Rol')->badge()->placeholder('Sin acceso'),
            ])
            ->recordActions([
                EditAction::make()->using(fn (User $record, array $data): User => self::save($record, $data)),
                DeleteAction::make()->modalDescription('La persona pierde el acceso al panel de pedidos.'),
            ]);
    }

    /**
     * The role is not mass assignable, so it is only written from here.
     *
     * @param  array<string, mixed>  $data
     */
    public static function save(User $user, array $data): User
    {
        $user->forceFill($data)->save();

        return $user;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStaff::route('/'),
        ];
    }
}
