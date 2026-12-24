<?php

namespace App\Filament\Orders\Pages;

use App\Filament\Resources\Branches\Schemas\BranchForm;
use App\Models\Branch;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * What the manager keeps up to date about their own branch.
 *
 * @property-read Schema $form
 */
class BranchSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Sucursal';

    protected static ?string $navigationLabel = 'Horarios y contacto';

    protected static ?string $title = 'Horarios y contacto';

    protected static ?string $slug = 'ajustes';

    protected static ?int $navigationSort = 30;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Gate::allows('update', Filament::getTenant());
    }

    public function mount(): void
    {
        $this->form->fill(BranchForm::state($this->branch()));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->model($this->branch())
            ->statePath('data')
            ->columns(2)
            ->components([BranchForm::contact()->columns(2)->columnSpanFull(), BranchForm::pickup()]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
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
        Gate::authorize('update', $this->branch());

        $this->branch()->update($this->form->getState());

        Notification::make()->success()->title('Cambios guardados')->send();
    }

    private function branch(): Branch
    {
        return Filament::getTenant();
    }
}
