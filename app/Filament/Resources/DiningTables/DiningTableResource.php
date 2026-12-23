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
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class DiningTableResource extends Resource
{
    protected static ?string $model = DiningTable::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|UnitEnum|null $navigationGroup = 'Restaurante';

    protected static ?string $navigationLabel = 'Mesas y QR';

    protected static ?string $modelLabel = 'mesa';

    protected static ?string $pluralModelLabel = 'mesas';

    protected static ?string $slug = 'mesas';

    public static function getRecordTitle(mixed $record): ?string
    {
        return $record?->name();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('number')
                    ->label('Número')
                    ->required()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(999)
                    ->unique()
                    ->validationMessages(['unique' => 'Ya existe una mesa con ese número.'])
                    ->helperText('No se repite en todo el local, aunque cambie el sector.'),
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
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('openSession')->withExists('sessions'))
            ->defaultSort('number')
            ->columns([
                TextColumn::make('number')->label('Mesa')->sortable()->searchable(),
                TextColumn::make('sector')->label('Sector')->badge()->sortable(),
                ToggleColumn::make('is_active')->label('Activa'),
            ])
            ->filters([
                SelectFilter::make('sector')->label('Sector')->options(fn (): array => self::sectors()),
            ])
            ->recordActions([
                Action::make('viewQr')
                    ->label('Ver QR')
                    ->icon(Heroicon::OutlinedQrCode)
                    ->modalHeading(fn (DiningTable $record): string => "{$record->name()} · {$record->sector}")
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
                        ->url(fn (DiningTable $record): string => route('filament.admin.qr.table', ['table' => $record->id]), shouldOpenInNewTab: true),
                    EditAction::make(),
                    Action::make('regenerateQr')
                        ->label('Regenerar QR')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->color('warning')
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

    public static function getPages(): array
    {
        return [
            'index' => ManageDiningTables::route('/'),
        ];
    }
}
