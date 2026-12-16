<?php

namespace Modules\Educacao\Filament\Resources\Matriculas\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use Modules\Educacao\Actions\GestaoMatricula;
use Modules\Educacao\Filament\Resources\Matriculas\MatriculaResource;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Escola;

class ListMatriculas extends ListRecords
{
    protected static string $resource = MatriculaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rematricula')->label('Rematrícula')->icon(Heroicon::OutlinedArrowPathRoundedSquare)->color('gray')
                ->visible(fn () => auth()->user()->can('edu.matriculas.gerenciar'))
                ->modalHeading('Rematrícula em lote')
                ->modalDescription('Aprovados vão para a série seguinte e reprovados permanecem na mesma série, na mesma escola e sem turma. Alunos sem resultado final ou já matriculados no ano de destino são ignorados.')
                ->schema([
                    Select::make('origem')->label('Ano de origem')->required()
                        ->options(fn () => AnoLetivo::orderByDesc('ano')->pluck('ano', 'id'))->default(fn () => AnoLetivo::corrente()?->id),
                    Select::make('destino')->label('Ano de destino')->required()->different('origem')
                        ->options(fn () => AnoLetivo::where('situacao', '!=', 'encerrado')->orderByDesc('ano')->pluck('ano', 'id')),
                    Select::make('escola')->label('Escola')
                        ->placeholder(fn () => auth()->user()->can('edu.rede.todas') ? 'Toda a rede' : 'Selecione')
                        ->required(fn () => ! auth()->user()->can('edu.rede.todas'))
                        ->options(fn () => Escola::visiveisPara(auth()->user())->where('ativo', true)->orderBy('nome')->pluck('nome', 'id')),
                ])
                ->action(function (array $data) {
                    abort_if(filled($data['escola'] ?? null) && ! Escola::visiveisPara(auth()->user())->whereKey($data['escola'])->exists(), 403);
                    try {
                        $r = app(GestaoMatricula::class)->rematricular(AnoLetivo::findOrFail($data['origem']), AnoLetivo::findOrFail($data['destino']), $data['escola'] ?? null);
                    } catch (ValidationException $e) {
                        throw ValidationException::withMessages(['mountedActions.0.data.destino' => collect($e->errors())->flatten()->all()]);
                    }
                    Notification::make()->title("{$r['rematriculados']} aluno(s) rematriculado(s)")
                        ->body("Concluintes: {$r['concluintes']} · Já matriculados: {$r['ja_matriculados']} · Sem resultado final: {$r['sem_resultado']}")
                        ->success()->persistent()->send();
                }),
            CreateAction::make(),
        ];
    }
}
