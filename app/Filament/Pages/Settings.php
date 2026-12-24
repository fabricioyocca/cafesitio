<?php

namespace App\Filament\Pages;

use App\Filament\Forms\ImageUpload;
use App\Models\SiteSetting;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Configuración';

    protected static ?string $navigationLabel = 'Ajustes generales';

    protected static ?string $title = 'Ajustes generales';

    protected static ?string $slug = 'ajustes';

    private const DAYS = [1 => 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->fillForm(SiteSetting::current());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->model(SiteSetting::current())
            ->statePath('data')
            ->columns(2)
            ->components([
                Section::make('Marca')
                    ->schema([
                        TextInput::make('tagline')->label('Frase de marca')->required()->maxLength(80),
                        ImageUpload::make('logo', 'settings', null)
                            ->label('Logo')
                            ->imageEditor(false)
                            ->helperText('Opcional. PNG o WebP con fondo transparente y letras oscuras. Si lo dejás vacío se usa el logo original.'),
                    ]),
                Section::make('Contacto')
                    ->schema([
                        TextInput::make('phone')->label('Teléfono')->tel()->maxLength(40),
                        TextInput::make('whatsapp')
                            ->label('WhatsApp')
                            ->tel()
                            ->maxLength(40)
                            ->helperText('Con código de país, por ejemplo +54 9 11 1234-5678. Activa el botón “Reservar”.'),
                        TextInput::make('email')->label('Email')->email()->maxLength(120),
                    ]),
                Section::make('Ubicación')
                    ->schema([
                        TextInput::make('address')->label('Dirección')->maxLength(160),
                        TextInput::make('city')->label('Ciudad')->maxLength(80),
                        TextInput::make('map_query')
                            ->label('Búsqueda para el mapa')
                            ->helperText('Lo que escribirías en Google Maps (ej.: “MANINA, Av. Siempreviva 742, Córdoba”). Si está vacío no se muestra el mapa.')
                            ->maxLength(200),
                    ]),
                Section::make('Horarios')
                    ->schema([
                        Repeater::make('hours')
                            ->hiddenLabel()
                            ->schema([
                                TextInput::make('days')->label('Días')->required()->maxLength(60),
                                TextInput::make('time')->label('Horario')->required()->maxLength(40),
                            ])
                            ->columns(2)
                            ->reorderable()
                            ->addActionLabel('Agregar horario')
                            ->defaultItems(0),
                    ]),
                Section::make('Retiro de pedidos para llevar')
                    ->description('Cuándo se puede retirar. No cambia el texto de horarios que se muestra en el sitio.')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Group::make(array_map($this->dayFields(...), array_keys(self::DAYS), self::DAYS)),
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
                    ]),
                Section::make('Redes sociales')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('socials')
                            ->hiddenLabel()
                            ->schema([
                                Select::make('network')
                                    ->label('Red')
                                    ->options([
                                        'instagram' => 'Instagram',
                                        'facebook' => 'Facebook',
                                        'tiktok' => 'TikTok',
                                        'whatsapp' => 'WhatsApp',
                                        'link' => 'Otro enlace',
                                    ])
                                    ->required(),
                                TextInput::make('label')->label('Nombre visible')->required()->maxLength(40),
                                TextInput::make('handle')->label('Usuario')->placeholder('@maninacocina')->maxLength(60),
                                TextInput::make('url')->label('Enlace')->url()->required()->maxLength(255),
                            ])
                            ->columns(4)
                            ->reorderable()
                            ->addActionLabel('Agregar red'),
                    ]),
            ]);
    }

    private function fillForm(SiteSetting $setting): void
    {
        $this->form->fill([
            ...$setting->attributesToArray(),
            'pickup_hours' => $setting->pickupHours(),
            'closed_dates' => $setting->closedDates(),
        ]);
    }

    private function dayFields(int $day, string $name): Grid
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

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')->label('Guardar cambios')->submit('save')->keyBindings(['mod+s']),
                        ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        $setting = SiteSetting::current();
        $setting->update($this->form->getState());

        $this->fillForm($setting->refresh());

        Notification::make()->success()->title('Ajustes guardados')->send();
    }
}
