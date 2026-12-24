<?php

namespace App\Filament\Resources\Staff;

use App\Filament\Forms\AssignmentFields;
use App\Filament\Forms\PersonFields;
use App\Filament\Resources\Staff\Pages\ManageStaff;
use App\Models\Branch;
use App\Models\BranchAssignment;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * People who use the orders panel, in any branch. Nobody is deleted, so what they did keeps
 * their name: they are deactivated. Administrators are left out on purpose: they are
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
        return parent::getEloquentQuery()->where('is_admin', false)->with('assignments.branch');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                PersonFields::name(),
                PersonFields::email()->unique(),
                PersonFields::password()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation): string => $operation === 'create'
                        ? 'Al menos 12 caracteres, con letras y números.'
                        : 'Dejala vacía para no cambiarla.'),
                Toggle::make('is_active')
                    ->label('Trabaja en MANINA')
                    ->helperText('Si lo apagás pierde el acceso a todas las sucursales, y lo que hizo queda registrado.')
                    ->default(true),
                Repeater::make('assignments')
                    ->label('Dónde trabaja')
                    ->relationship()
                    ->schema([
                        Select::make('branch_id')->label('Sucursal')->options(fn (): array => Branch::query()->orderBy('name')->pluck('name', 'id')->all())->required()->native(false),
                        ...AssignmentFields::make(),
                    ])
                    ->columns(2)
                    ->defaultItems(1)
                    ->reorderable(false)
                    ->addActionLabel('Agregar otra sucursal u otro horario')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('assignments')
                    ->label('Dónde trabaja')
                    ->state(fn (User $record): array => $record->assignments
                        ->reject(fn (BranchAssignment $assignment): bool => $assignment->hasEnded())
                        ->map(fn (BranchAssignment $assignment): string => "{$assignment->branch->name} · {$assignment->role->getLabel()} · {$assignment->schedule()}")
                        ->values()
                        ->all())
                    ->listWithLineBreaks()
                    ->placeholder('Sin sucursal'),
                IconColumn::make('is_active')->label('Activo')->boolean(),
            ])
            ->filters([
                SelectFilter::make('branch')
                    ->label('Sucursal')
                    ->options(fn (): array => Branch::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when($data['value'], fn (Builder $query, string $id): Builder => $query->whereRelation('assignments', 'branch_id', $id))),
            ])
            ->recordActions([
                EditAction::make()->using(fn (User $record, array $data): User => self::save($record, $data)),
            ]);
    }

    /**
     * Whether they are active is not mass assignable, so it is only written from here.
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
