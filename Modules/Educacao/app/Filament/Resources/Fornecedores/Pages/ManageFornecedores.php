<?php

namespace Modules\Educacao\Filament\Resources\Fornecedores\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Educacao\Filament\Resources\Fornecedores\FornecedorResource;

class ManageFornecedores extends ManageRecords
{
    protected static string $resource = FornecedorResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
