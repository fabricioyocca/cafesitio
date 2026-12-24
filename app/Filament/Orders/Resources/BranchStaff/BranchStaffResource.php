<?php

namespace App\Filament\Orders\Resources\BranchStaff;

use App\Filament\Forms\AssignmentFields;
use App\Filament\Forms\PersonFields;
use App\Filament\Orders\Resources\BranchStaff\Pages\ManageBranchStaff;
use App\Models\BranchAssignment;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Staff of the branch in the address. Each row is somebody's place in it, so taking it away
 * does not affect the other branches where they work.
 */
class BranchStaffResource extends Resource
{
    protected static ?string $model = BranchAssignment::class;

    /**
     * The automatic scope of Filament applies to every query of the model in the panel, also
     * when looking for the other branches of a person. This one only filters the list.
     */
    protected static bool $isScopedToTenant = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Sucursal';

    protected static ?string $navigationLabel = 'Personal';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'integrante del personal';

    protected static ?string $pluralModelLabel = 'personal';

    protected static ?string $slug = 'personal';

    /**
     * @return Builder<BranchAssignment>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereBelongsTo(Filament::getTenant())->with('user');
    }

    public static function getRecordTitle(mixed $record): ?string
    {
        return $record?->user->name;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(AssignmentFields::make());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('Todavía no hay nadie en esta sucursal')
            ->emptyStateDescription('Tocá «Agregar empleado» para crear su usuario.')
            ->columns([
                TextColumn::make('user.name')->label('Nombre')->searchable()->sortable()->description(fn (BranchAssignment $record): string => $record->user->email),
                TextColumn::make('role')->label('Rol')->badge(),
                TextColumn::make('schedule')->label('Cuándo trabaja acá')->state(fn (BranchAssignment $record): string => $record->schedule())->wrap(),
                TextColumn::make('access')
                    ->label('Hoy')
                    ->badge()
                    ->state(fn (BranchAssignment $record): string => match (true) {
                        ! $record->user->is_active => 'Dado de baja',
                        $record->hasEnded() => 'Terminó',
                        $record->isValidOn(BranchAssignment::today()) => 'Puede entrar',
                        default => 'No trabaja hoy',
                    })
                    ->color(fn (string $state): string => $state === 'Puede entrar' ? 'success' : 'gray'),
            ])
            ->recordActions([
                EditAction::make()->label('Rol y días'),
                self::resetPasswordAction(),
                DeleteAction::make()
                    ->label('Quitar')
                    ->modalHeading(fn (BranchAssignment $record): string => "Quitar a {$record->user->name} de esta sucursal")
                    ->modalDescription('Pierde el acceso a esta sucursal enseguida. Si trabaja en otras, ahí no cambia nada.')
                    ->successNotificationTitle('Ya no tiene acceso a esta sucursal.'),
            ]);
    }

    private static function resetPasswordAction(): Action
    {
        return Action::make('resetPassword')
            ->label('Cambiar contraseña')
            ->icon(Heroicon::OutlinedKey)
            ->color('gray')
            ->authorize(fn (BranchAssignment $record): bool => Gate::allows('resetPassword', $record))
            ->modalHeading(fn (BranchAssignment $record): string => "Contraseña nueva para {$record->user->name}")
            ->schema([PersonFields::password()])
            ->action(function (BranchAssignment $record, array $data): void {
                $record->user->update(['password' => $data['password']]);

                Notification::make()->success()->title('Contraseña cambiada. Pasásela en persona.')->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBranchStaff::route('/'),
        ];
    }
}
