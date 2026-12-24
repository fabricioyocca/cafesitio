<?php

namespace App\Filament\Forms;

use App\Enums\StaffRole;
use App\Models\BranchAssignment;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;

/**
 * What somebody does in a branch and when.
 */
class AssignmentFields
{
    /**
     * @return array{Select, ToggleButtons, DatePicker, DatePicker}
     */
    public static function make(): array
    {
        return [
            Select::make('role')
                ->label('Rol')
                ->options(fn (): array => StaffRole::assignableBy(auth()->user()))
                ->required()
                ->native(false)
                ->helperText('Cocina prepara. Mozo atiende las mesas. Caja además cobra. El encargado hace todo en su sucursal.'),
            ToggleButtons::make('weekdays')
                ->label('Días')
                ->options(BranchAssignment::WEEKDAYS)
                ->multiple()
                ->inline()
                ->columnSpanFull()
                ->dehydrateStateUsing(fn (?array $state): ?array => blank($state) ? null : array_map(intval(...), array_values($state)))
                ->helperText('Sin marcar ninguno, trabaja todos los días.'),
            DatePicker::make('starts_on')->label('Desde (opcional)'),
            DatePicker::make('ends_on')
                ->label('Hasta (opcional)')
                ->afterOrEqual('starts_on')
                ->validationMessages(['after_or_equal' => 'Tiene que ser igual o posterior a «Desde».'])
                ->helperText('Después de ese día pierde el acceso solo. Para un único día, poné la misma fecha en los dos.'),
        ];
    }
}
