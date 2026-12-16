<?php

namespace Modules\Educacao\Filament\Resources\Turmas\Pages;

use App\Support\Modulos\Modulos;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Modules\Educacao\Actions\Diario;
use Modules\Educacao\Filament\Resources\Turmas\TurmaResource;
use Modules\Educacao\Filament\Support\DocumentosAcoes;

class EditTurma extends EditRecord
{
    protected static string $resource = TurmaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DocumentosAcoes::turma(),
            Action::make('resultadoFinal')->label('Fechar resultado final')->icon(Heroicon::OutlinedCheckBadge)->color('warning')
                ->visible(fn () => Modulos::habilitado('educacao.diario') && auth()->user()->can('edu.turmas.gerenciar'))
                ->requiresConfirmation()
                ->modalDescription('Alunos cursando com todas as notas lançadas passam a "Aprovado" ou "Reprovado" (média e frequência mínima do ano letivo). Alunos com notas pendentes não são alterados.')
                ->action(function () {
                    $r = app(Diario::class)->fecharResultado($this->getRecord());
                    Notification::make()->title('Resultado final processado')
                        ->body("Aprovados: {$r['aprovado']} · Reprovados: {$r['reprovado']} · Pendentes: {$r['pendente']}")
                        ->success()->send();
                }),
        ];
    }
}
