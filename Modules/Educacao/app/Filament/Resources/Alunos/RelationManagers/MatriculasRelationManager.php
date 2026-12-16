<?php

namespace Modules\Educacao\Filament\Resources\Alunos\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Educacao\Actions\GestaoMatricula;
use Modules\Educacao\Filament\Resources\Matriculas\MatriculaResource;
use Modules\Educacao\Filament\Support\MatriculaCampos;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Support\Edu;

/** Histórico escolar do aluno na rede (todas as matrículas, de qualquer escola). */
class MatriculasRelationManager extends RelationManager
{
    protected static string $relationship = 'matriculas';

    protected static ?string $inverseRelationship = 'aluno';

    protected static ?string $title = 'Matrículas na rede';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['escola', 'serie', 'turma', 'anoLetivo']))
            ->columns([
                TextColumn::make('anoLetivo.ano')->label('Ano'),
                TextColumn::make('codigo')->label('Matrícula'),
                TextColumn::make('escola.nome')->label('Escola'),
                TextColumn::make('serie.nome')->label('Série'),
                TextColumn::make('turma.nome')->label('Turma')->placeholder('—'),
                TextColumn::make('situacao')->label('Situação')->badge()->formatStateUsing(fn ($state) => Edu::SITUACOES_MATRICULA[$state] ?? $state)
                    ->color(fn ($state) => $state === 'cursando' ? 'success' : 'gray'),
                TextColumn::make('data_matricula')->label('Entrada')->date('d/m/Y'),
                TextColumn::make('data_saida')->label('Saída')->date('d/m/Y')->placeholder('—'),
            ])
            ->headerActions([
                Action::make('matricular')->label('Nova matrícula')->icon(Heroicon::OutlinedPlus)
                    ->visible(fn () => auth()->user()->can('edu.matriculas.gerenciar'))
                    ->schema(MatriculaCampos::camposNovaMatricula())
                    ->action(fn (array $data) => MatriculaCampos::executar(
                        fn () => app(GestaoMatricula::class)->matricular($data + ['aluno_id' => $this->getOwnerRecord()->id]),
                        'Matrícula realizada.')),
            ])
            ->recordActions([ActionGroup::make(MatriculaCampos::acoes())])
            ->recordUrl(fn (Matricula $r) => MatriculaResource::getUrl('view', ['record' => $r]))
            ->defaultSort('data_matricula', 'desc');
    }
}
