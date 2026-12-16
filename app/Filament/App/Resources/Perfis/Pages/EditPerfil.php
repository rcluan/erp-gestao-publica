<?php

namespace App\Filament\App\Resources\Perfis\Pages;

use App\Filament\App\Resources\Perfis\PerfilResource;
use App\Models\Perfil;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditPerfil extends EditRecord
{
    protected static string $resource = PerfilResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, 'grupos' => PerfilResource::gruposDoPerfil($this->getRecord())];
    }

    /** @param  Perfil  $record */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        DB::transaction(function () use ($record, $data) {
            $record->update(['rotulo' => $data['rotulo'], 'descricao' => $data['descricao'] ?? null]);
            if (! $record->protegido()) {
                PerfilResource::salvarPermissoes($record, $data['grupos'] ?? []);
            }
        });

        return $record;
    }
}
