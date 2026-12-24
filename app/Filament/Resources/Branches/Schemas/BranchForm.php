<?php

namespace App\Filament\Resources\Branches\Schemas;

use App\Models\Branch;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;

/**
 * Fields of a branch. Administrators edit all of them; its manager, only the contact and hours.
 */
class BranchForm
{
    private const DAYS = [1 => 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    /**
     * Stored values ready to fill the form, with the hours by default when they were never saved.
     *
     * @return array<string, mixed>
     */
    public static function state(Branch $branch): array
    {
        return [...$branch->attributesToArray(), 'pickup_hours' => $branch->pickupHours(), 'closed_dates' => $branch->closedDates()];
    }

    public static function identity(): Section
    {
        return Section::make('Sucursal')
            ->schema([
                TextInput::make('name')
                    ->label('Nombre')
                    ->placeholder('Alvear')
                    ->required()
                    ->maxLength(80)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set, ?string $state, string $operation): mixed => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                TextInput::make('slug')
                    ->label('Dirección web')
                    ->prefix('/pedidos/')
                    ->helperText('Minúsculas, números y guiones. Si la cambiás, los enlaces guardados de esta sucursal dejan de servir. Los QR de las mesas no cambian.')
                    ->required()
                    ->maxLength(60)
                    ->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')
                    ->notIn(Branch::RESERVED_SLUGS)
                    ->unique()
                    ->validationMessages([
                        'regex' => 'Usá solo minúsculas, números y guiones.',
                        'not_in' => 'Esa palabra la usa el sistema. Elegí otra.',
                        'unique' => 'Ya hay una sucursal con esa dirección web.',
                    ]),
                Toggle::make('is_public')
                    ->label('Visible para los clientes')
                    ->helperText('Prendela cuando el local esté listo. Apagada, los clientes no la ven en la web ni pueden pedir para llevar.')
                    ->default(false),
                TextInput::make('sort_order')->label('Orden en la lista')->integer()->minValue(0)->maxValue(999)->default(0)->required(),
            ]);
    }

    public static function contact(): Section
    {
        return Section::make('Contacto y ubicación')
            ->schema([
                TextInput::make('address')->label('Dirección')->maxLength(160)->helperText('También sale en los tickets.'),
                TextInput::make('city')->label('Ciudad')->maxLength(80),
                TextInput::make('phone')->label('Teléfono')->tel()->maxLength(40),
                TextInput::make('whatsapp')->label('WhatsApp')->tel()->maxLength(40)->helperText('Con código de país, por ejemplo +54 9 385 123-4567.'),
                TextInput::make('map_query')->label('Búsqueda para el mapa')->maxLength(200)->helperText('Lo que escribirías en Google Maps.'),
            ]);
    }

    public static function pickup(): Section
    {
        return Section::make('Pedidos para llevar')
            ->description('Cuándo se puede retirar en esta sucursal.')
            ->columnSpanFull()
            ->columns(2)
            ->schema([
                Toggle::make('accepts_takeaway')->label('Toma pedidos para llevar')->default(true)->columnSpanFull(),
                Group::make(array_map(self::dayFields(...), array_keys(self::DAYS), self::DAYS)),
                Repeater::make('closed_dates')
                    ->label('Feriados y días cerrados')
                    ->schema([
                        DatePicker::make('date')->label('Día')->required(),
                        TextInput::make('reason')->label('Motivo (opcional)')->placeholder('Navidad')->maxLength(60),
                        Toggle::make('every_year')->label('Se repite todos los años')->default(false)->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->reorderable(false)
                    ->addActionLabel('Agregar día cerrado')
                    ->defaultItems(0),
            ]);
    }

    private static function dayFields(int $day, string $name): Grid
    {
        $isOpen = fn (Get $get): bool => (bool) $get('is_open');

        return Grid::make(3)
            ->statePath("pickup_hours.{$day}")
            ->schema([
                Toggle::make('is_open')->label($name)->inline(false)->live(),
                TextInput::make('from')->label('Desde')->type('time')->rules(['date_format:H:i'])->required($isOpen)->visible($isOpen),
                TextInput::make('until')
                    ->label('Hasta')
                    ->type('time')
                    ->rules(['date_format:H:i', fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        if ($value <= $get('from')) {
                            $fail('Tiene que ser más tarde que la apertura.');
                        }
                    }])
                    ->required($isOpen)
                    ->visible($isOpen),
            ]);
    }
}
