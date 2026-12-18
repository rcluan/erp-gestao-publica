<?php

namespace Modules\AssistenciaSocial\Filament\Widgets;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\ProntuarioResource;
use Modules\AssistenciaSocial\Filament\Resources\Visitas\VisitaResource;
use Modules\AssistenciaSocial\Models\Prontuario;
use Modules\AssistenciaSocial\Support\AlertaFrequenciaEscolar;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Services\Rendimento;

/** Alerta da Educação para o CRAS: Bolsa Família com frequência escolar abaixo do mínimo. */
class FrequenciaEscolarBolsaFamilia extends TableWidget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return AlertaFrequenciaEscolar::disponivel()
            && (auth()->user()?->canAny(['social.prontuario.visualizar', 'social.atendimentos.registrar']) ?? false);
    }

    private static function prontuarioDe(Matricula $m): ?Prontuario
    {
        $familia = $m->aluno->pessoa->familia_id;

        return $familia ? Prontuario::where('familia_id', $familia)->first() : null;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Bolsa Família: alunos com frequência escolar abaixo do mínimo')
            ->description('Informado pela Educação. Risco de descumprimento de condicionalidade: considere busca ativa e acompanhamento familiar.')
            ->query(fn () => Matricula::query()->with(['aluno.pessoa.familia.responsavel', 'escola', 'turma'])
                ->whereIn('id', AlertaFrequenciaEscolar::matriculas(auth()->user()) ?: [0]))
            ->columns([
                TextColumn::make('aluno.pessoa.nome')->label('Aluno(a)')->formatStateUsing(fn ($state, Matricula $record) => $record->aluno->nome())
                    ->description(fn (Matricula $record) => $record->escola->nome.($record->turma ? ' · '.$record->turma->nome : '')),
                TextColumn::make('frequencia')->label('Frequência')->badge()->color('danger')
                    ->state(fn (Matricula $record) => Rendimento::de($record)->frequencia()['percentual'])
                    ->formatStateUsing(fn ($state) => $state !== null ? number_format($state, 1, ',', '').'%' : '—'),
                TextColumn::make('familia')->label('Família')->placeholder('Sem família no cadastro único')
                    ->state(fn (Matricula $record) => $record->aluno->pessoa->familia?->rotulo()),
                TextColumn::make('prontuario')->label('Prontuário SUAS')->badge()
                    ->state(fn (Matricula $record) => static::prontuarioDe($record)?->numero ?? 'Sem prontuário')
                    ->color(fn ($state) => $state === 'Sem prontuário' ? 'warning' : 'success'),
            ])
            ->recordActions([
                Action::make('ver')->label('Prontuário')->icon(Heroicon::OutlinedFolderOpen)
                    ->visible(fn (Matricula $record) => ($p = static::prontuarioDe($record)) && ProntuarioResource::canView($p) && $p->visivelPara(auth()->user()))
                    ->url(fn (Matricula $record) => ProntuarioResource::getUrl('view', ['record' => static::prontuarioDe($record)])),
                Action::make('abrir')->label('Abrir prontuário')->icon(Heroicon::OutlinedFolderPlus)
                    ->visible(fn (Matricula $record) => $record->aluno->pessoa->familia_id && ! static::prontuarioDe($record) && ProntuarioResource::canCreate())
                    ->url(fn (Matricula $record) => ProntuarioResource::getUrl('create', ['familia' => $record->aluno->pessoa->familia_id])),
                Action::make('visita')->label('Busca ativa')->icon(Heroicon::OutlinedHomeModern)->color('gray')
                    ->visible(fn (Matricula $record) => $record->aluno->pessoa->familia_id && VisitaResource::canCreate())
                    ->url(fn (Matricula $record) => VisitaResource::getUrl('create', ['familia' => $record->aluno->pessoa->familia_id, 'busca_ativa' => 1])),
            ])
            ->paginated([5, 10, 25])->defaultPaginationPageOption(5)
            ->emptyStateHeading('Nenhum aluno do Bolsa Família abaixo da frequência mínima');
    }
}
