<?php

namespace Modules\AssistenciaSocial\Filament\Resources\MedidasSocioeducativas\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\AssistenciaSocial\Filament\Resources\MedidasSocioeducativas\MedidaSocioeducativaResource;

class ManageMedidasSocioeducativas extends ManageRecords
{
    protected static string $resource = MedidaSocioeducativaResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Registrar medida')->modalWidth('4xl')];
    }
}
