<?php

namespace App\Filament\Admin\Resources\Tenants\Pages;

use App\Filament\Admin\Resources\Tenants\TenantResource;
use App\Models\Tenant;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class EditTenant extends EditRecord
{
    protected static string $resource = TenantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalHeading('Excluir órgão e TODOS os seus dados?')
                ->modalDescription('O schema do banco deste órgão será apagado. Exporte os dados antes. Esta ação é irreversível.'),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Tenant $tenant */
        $tenant = $this->getRecord();

        return $data + [
            'modulos_licenciados' => $tenant->modulos()->where('ativo', true)->pluck('modulo')->all(),
            'nome_exibicao' => $tenant->nome_exibicao,
            'cor_primaria' => $tenant->cor_primaria,
            'brasao_path' => $tenant->brasao_path,
        ];
    }

    /** @param  Tenant  $record */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        DB::transaction(function () use ($record, $data) {
            $record->update(Arr::except($data, ['modulos_licenciados', 'id']));

            $selecionados = $data['modulos_licenciados'] ?? [];
            // Desativa (não apaga) para manter o histórico de licenças.
            $record->modulos()->whereNotIn('modulo', $selecionados)->update(['ativo' => false]);
            foreach ($selecionados as $modulo) {
                $record->modulos()->updateOrCreate(['modulo' => $modulo], ['ativo' => true]);
            }
        });

        return $record;
    }
}
