<?php

namespace App\Filament\Resources\Branches\Pages;

use App\Filament\Resources\Branches\BranchResource;
use App\Filament\Resources\Branches\Schemas\BranchForm;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBranch extends EditRecord
{
    protected static string $resource = BranchResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return BranchForm::state($this->getRecord());
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->modalDescription('Solo se puede borrar una sucursal que nunca se usó. Las demás se ocultan.'),
        ];
    }
}
