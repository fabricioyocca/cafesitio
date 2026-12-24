<?php

namespace App\Filament\Pages;

use App\Filament\Forms\ImageUpload;
use App\Models\SiteSetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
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
                    ->description('Lo que muestra la portada del sitio. Los datos de cada local se cargan en Sucursales.')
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
        $this->form->fill($setting->attributesToArray());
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
