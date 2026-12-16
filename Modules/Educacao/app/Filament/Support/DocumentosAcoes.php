<?php

namespace Modules\Educacao\Filament\Support;

use App\Support\Modulos\Modulos;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Modules\Educacao\Models\Aluno;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Turma;

/** Botões de emissão de PDF (abrem em nova aba). */
final class DocumentosAcoes
{
    public static function url(string $tipo, int $id, array $query = []): string
    {
        return route('educacao.documento', ['tipo' => $tipo, 'id' => $id, ...$query]);
    }

    public static function matricula(): ActionGroup
    {
        return ActionGroup::make([
            Action::make('declaracao')->label('Declaração de matrícula')->icon(Heroicon::OutlinedDocumentText)
                ->visible(fn () => auth()->user()->can('edu.matriculas.gerenciar'))
                ->url(fn (Matricula $record) => self::url('declaracao-matricula', $record->id), shouldOpenInNewTab: true),
            Action::make('boletim')->label('Boletim escolar')->icon(Heroicon::OutlinedAcademicCap)
                ->visible(fn () => Modulos::habilitado('educacao.diario'))
                ->url(fn (Matricula $record) => self::url('boletim', $record->id), shouldOpenInNewTab: true),
        ])->label('Documentos')->icon(Heroicon::OutlinedPrinter)->button()->color('gray');
    }

    public static function aluno(): ActionGroup
    {
        return ActionGroup::make([
            Action::make('ficha')->label('Ficha do aluno')->icon(Heroicon::OutlinedIdentification)
                ->url(fn (Aluno $record) => self::url('ficha-aluno', $record->id), shouldOpenInNewTab: true),
            Action::make('historico')->label('Histórico escolar')->icon(Heroicon::OutlinedAcademicCap)
                ->visible(fn () => Modulos::habilitado('educacao.diario'))
                ->url(fn (Aluno $record) => self::url('historico', $record->id), shouldOpenInNewTab: true),
        ])->label('Documentos')->icon(Heroicon::OutlinedPrinter)->button()->color('gray');
    }

    public static function turma(): ActionGroup
    {
        return ActionGroup::make([
            Action::make('lista')->label('Relação de alunos')->icon(Heroicon::OutlinedQueueList)
                ->url(fn (Turma $record) => self::url('lista-turma', $record->id), shouldOpenInNewTab: true),
            Action::make('mapa')->label('Mapa de frequência')->icon(Heroicon::OutlinedCalendarDays)
                ->visible(fn () => Modulos::habilitado('educacao.diario'))
                ->schema(fn (Turma $record) => [
                    TextInput::make('mes')->label('Mês')->type('month')->required()->default(now()->format('Y-m')),
                    Select::make('componente')->label('Componente')->placeholder('Todos')
                        ->options($record->serie->componentes()->orderBy('nome')->pluck('nome', 'edu_componentes.id')),
                ])
                ->action(fn (array $data, Turma $record, $livewire) => $livewire->js(
                    'window.open('.json_encode(self::url('mapa-frequencia', $record->id, array_filter(['mes' => $data['mes'], 'componente' => $data['componente'] ?? null]))).", '_blank')"
                )),
        ])->label('Documentos')->icon(Heroicon::OutlinedPrinter)->button()->color('gray');
    }
}
