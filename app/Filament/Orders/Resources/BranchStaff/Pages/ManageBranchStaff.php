<?php

namespace App\Filament\Orders\Resources\BranchStaff\Pages;

use App\Filament\Forms\AssignmentFields;
use App\Filament\Forms\PersonFields;
use App\Filament\Orders\Resources\BranchStaff\BranchStaffResource;
use App\Models\BranchAssignment;
use App\Services\StaffManager;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class ManageBranchStaff extends ManageRecords
{
    protected static string $resource = BranchStaffResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addExisting')
                ->label('Sumar a alguien de otra sucursal')
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->color('gray')
                ->authorize(fn (): bool => Gate::allows('create', BranchAssignment::class))
                ->modalDescription('Para quien ya tiene usuario en MANINA. Sigue entrando con su misma contraseña y no pierde sus otras sucursales.')
                ->schema([
                    PersonFields::email()->rule(fn (StaffManager $staff): Closure => function (string $attribute, mixed $value, Closure $fail) use ($staff): void {
                        if (! $staff->findByEmail((string) $value)) {
                            $fail('No hay ningún empleado activo con ese email.');
                        }
                    }),
                    ...AssignmentFields::make(),
                ])
                ->modalSubmitActionLabel('Sumar')
                ->action(function (array $data, StaffManager $staff): void {
                    $user = $staff->findByEmail($data['email']);
                    $staff->assign(Filament::getTenant(), $user, $data, auth()->user());

                    Notification::make()->success()->title("{$user->name} ya puede trabajar en esta sucursal.")->send();
                }),
            Action::make('hire')
                ->label('Agregar empleado')
                ->icon(Heroicon::OutlinedUserPlus)
                ->authorize(fn (): bool => Gate::allows('create', BranchAssignment::class))
                ->schema([
                    PersonFields::name(),
                    PersonFields::email()
                        ->unique('users', 'email')
                        ->validationMessages(['unique' => 'Ya hay alguien con ese email. Usá «Sumar a alguien de otra sucursal».']),
                    PersonFields::password(),
                    ...AssignmentFields::make(),
                ])
                ->modalSubmitActionLabel('Agregar')
                ->action(function (array $data, StaffManager $staff): void {
                    $staff->hire(Filament::getTenant(), Arr::only($data, ['name', 'email', 'password']), $data, auth()->user());

                    Notification::make()->success()->title("{$data['name']} ya puede entrar con su email y contraseña.")->send();
                }),
        ];
    }
}
