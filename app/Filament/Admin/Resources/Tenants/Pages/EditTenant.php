<?php

namespace App\Filament\Admin\Resources\Tenants\Pages;

use App\Filament\Admin\Resources\Tenants\Schemas\TenantForm;
use App\Filament\Admin\Resources\Tenants\TenantResource;
use App\Jobs\ExportarOrgaoJob;
use App\Models\Tenant;
use App\Support\Modulos\Modulos;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class EditTenant extends EditRecord
{
    protected static string $resource = TenantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportar')->label('Exportar dados')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Gera um pacote com todos os dados do órgão (SQL, CSV e anexos). Você será notificado quando terminar.')
                ->action(function () {
                    ExportarOrgaoJob::dispatch($this->getRecord()->getKey(), auth()->id());
                    Notification::make()->title('Exportação iniciada')->body('Acompanhe pelas notificações.')->info()->send();
                }),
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
            'recursos' => $tenant->modulos()->get()->mapWithKeys(fn ($l) => [
                $l->modulo => $l->recursos ?? array_keys(Modulos::recursosOpcionais($l->modulo)),
            ])->all(),
            'nome_exibicao' => $tenant->nome_exibicao,
            'cor_primaria' => $tenant->cor_primaria,
            'brasao_path' => $tenant->brasao_path,
        ];
    }

    /** @param  Tenant  $record */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        DB::transaction(function () use ($record, $data) {
            $record->update(Arr::except($data, ['modulos_licenciados', 'recursos', 'id']));

            $licencas = TenantForm::licencasDoFormulario($data);
            // Desativa (não apaga) para manter o histórico de licenças.
            $record->modulos()->whereNotIn('modulo', array_keys($licencas))->update(['ativo' => false]);
            foreach ($licencas as $modulo => $recursos) {
                $record->modulos()->updateOrCreate(['modulo' => $modulo], ['ativo' => true, 'recursos' => $recursos]);
            }
        });

        return $record;
    }
}
