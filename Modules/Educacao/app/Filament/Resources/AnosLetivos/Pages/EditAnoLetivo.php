<?php

namespace Modules\Educacao\Filament\Resources\AnosLetivos\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use Modules\Educacao\Actions\GestaoMatricula;
use Modules\Educacao\Filament\Resources\AnosLetivos\AnoLetivoResource;

class EditAnoLetivo extends EditRecord
{
    protected static string $resource = AnoLetivoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('encerrar')->label('Encerrar ano letivo')->icon(Heroicon::OutlinedLockClosed)->color('danger')
                ->visible(fn () => $this->getRecord()->situacao !== 'encerrado')
                ->requiresConfirmation()
                ->modalDescription('Depois de encerrado, não é possível lançar frequência, notas ou novas matrículas neste ano. Todas as matrículas precisam ter situação final.')
                ->action(function () {
                    try {
                        app(GestaoMatricula::class)->encerrarAno($this->getRecord());
                    } catch (ValidationException $e) {
                        Notification::make()->title('Não foi possível encerrar')->body(collect($e->errors())->flatten()->first())->danger()->send();

                        return;
                    }
                    Notification::make()->title('Ano letivo encerrado.')->success()->send();
                    $this->refreshFormData(['situacao']);
                }),
        ];
    }
}
