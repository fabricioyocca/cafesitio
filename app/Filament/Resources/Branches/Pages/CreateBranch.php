<?php

namespace App\Filament\Resources\Branches\Pages;

use App\Filament\Resources\Branches\BranchResource;
use App\Filament\Resources\Branches\Schemas\BranchForm;
use App\Models\Branch;
use Filament\Resources\Pages\CreateRecord;

class CreateBranch extends CreateRecord
{
    protected static string $resource = BranchResource::class;

    protected function fillForm(): void
    {
        $this->form->fill([...BranchForm::state(new Branch), 'sort_order' => 0]);
    }
}
