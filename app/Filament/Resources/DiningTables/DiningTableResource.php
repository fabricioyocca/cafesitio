<?php

namespace App\Filament\Resources\DiningTables;

use App\Filament\Resources\DiningTables\Pages\ManageDiningTables;
use App\Models\DiningTable;
use App\Services\QrCodeGenerator;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class DiningTableResource extends Resource
{
    protected static ?string $model = DiningTable::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static ?int $navigationSort = 20;

    /** Tables already belong to a branch by themselves, in this panel and everywhere else. */
    protected static bool $isScopedToTenant = false;

    protected static ?string $navigationLabel = 'Mesas y QR';

    protected static ?string $modelLabel = 'mesa';

    protected static ?string $pluralModelLabel = 'mesas';

    protected static ?string $slug = 'mesas-y-qr';

    public static function getRecordTitle(mixed $record): ?string
    {
        return $record?->name();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('branch_id')
                    ->label('Sucursal')
                    ->relationship('branch', 'name')
                    ->required()
                    ->native(false)
                    ->live()
                    ->disabledOn('edit')
                    ->hidden(fn (): bool => Filament::getTenant() !== null),
                TextInput::make('number')
                    ->label('Número')
                    ->required()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(999)
                    ->unique(modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('branch_id', Filament::getTenant()?->getKey() ?? $get('branch_id')))
                    ->validationMessages(['unique' => 'Ya existe una mesa con ese número en la sucursal.'])
                    ->helperText('No se repite en la sucursal, aunque cambie el sector.'),
                TextInput::make('sector')
                    ->label('Sector')
                    ->required()
                    ->maxLength(60)
                    ->datalist(fn (): array => self::sectors()),
                Toggle::make('is_active')
                    ->label('Activa')
                    ->helperText('Si la desactivás, su QR deja de funcionar hasta que la vuelvas a activar.')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['openSession', 'branch'])->withExists('sessions'))
            ->defaultSort('number')
            ->columns([
                TextColumn::make('number')->label('Mesa')->sortable()->searchable(),
                TextColumn::make('branch.name')->label('Sucursal')->sortable()->hidden(fn (): bool => Filament::getTenant() !== null),
                TextColumn::make('sector')->label('Sector')->badge()->sortable(),
                ToggleColumn::make('is_active')->label('Activa'),
            ])
            ->filters([
                SelectFilter::make('branch')->label('Sucursal')->relationship('branch', 'name')->hidden(fn (): bool => Filament::getTenant() !== null),
                SelectFilter::make('sector')->label('Sector')->options(fn (): array => self::sectors()),
            ])
            ->recordActions([
                Action::make('viewQr')
                    ->label('Ver QR')
                    ->icon(Heroicon::OutlinedQrCode)
                    ->modalHeading(fn (DiningTable $record): string => "{$record->name()} · {$record->branch->name} · {$record->sector}")
                    ->modalContent(fn (DiningTable $record, QrCodeGenerator $qrCodes): View => view('admin.qr-preview', [
                        'table' => $record,
                        'qr' => $qrCodes->dataUri($record->menuUrl()),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),
                ActionGroup::make([
                    Action::make('printQr')
                        ->label('Imprimir QR')
                        ->icon(Heroicon::OutlinedPrinter)
                        ->url(fn (DiningTable $record): string => self::qrUrl('qr.table', ['table' => $record->id]), shouldOpenInNewTab: true),
                    EditAction::make(),
                    Action::make('regenerateQr')
                        ->label('Regenerar QR')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->color('warning')
                        ->authorize('update')
                        ->requiresConfirmation()
                        ->modalDescription('El QR impreso de esta mesa va a dejar de funcionar y vas a tener que imprimir el nuevo.')
                        ->action(fn (DiningTable $record) => $record->regenerateToken())
                        ->successNotificationTitle('QR regenerado. Imprimí el nuevo.'),
                    DeleteAction::make()
                        ->hidden(fn (DiningTable $record): bool => (bool) $record->sessions_exists)
                        ->modalDescription('El QR impreso de esta mesa va a dejar de funcionar.'),
                ]),
            ]);
    }

    /**
     * Sectors already in use, or the usual ones before any table exists.
     *
     * @return array<string, string>
     */
    public static function sectors(): array
    {
        $sectors = DiningTable::query()->distinct()->orderBy('sector')->pluck('sector', 'sector')->all();

        return $sectors ?: ['Salón' => 'Salón', 'Vereda' => 'Vereda'];
    }

    /**
     * Cards to print, in the panel where the person is.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function qrUrl(string $name, array $parameters = []): string
    {
        return Filament::getCurrentOrDefaultPanel()->route($name, [...array_filter(['tenant' => Filament::getTenant()?->slug]), ...$parameters]);
    }

    public static function getNavigationGroup(): string
    {
        return Filament::getTenant() ? 'Sucursal' : 'Restaurante';
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDiningTables::route('/'),
        ];
    }
}
