<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Visitas\Pages;

use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Modules\AssistenciaSocial\Filament\Resources\Visitas\VisitaResource;

class EditVisita extends EditRecord
{
    protected static string $resource = VisitaResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, 'tecnicos_ids' => $this->getRecord()->tecnicos()->pluck('users.id')->all()];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->update(Arr::only($data, ['unidade_id', 'familia_id', 'prevista_para', 'objetivo']));
        $record->tecnicos()->sync($data['tecnicos_ids'] ?? []);

        return $record;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
