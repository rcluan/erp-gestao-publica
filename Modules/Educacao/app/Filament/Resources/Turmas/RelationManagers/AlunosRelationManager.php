<?php

namespace Modules\Educacao\Filament\Resources\Turmas\RelationManagers;

use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;
use Modules\Educacao\Actions\GestaoMatricula;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Turma;
use Modules\Educacao\Support\Edu;

/** Alunos da turma (matrículas enturmadas) + enturmação em lote. */
class AlunosRelationManager extends RelationManager
{
    protected static string $relationship = 'matriculas';

    protected static ?string $inverseRelationship = 'turma';

    protected static ?string $title = 'Alunos da turma';

    protected static ?string $modelLabel = 'aluno';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('aluno.pessoa'))
            ->columns([
                TextColumn::make('codigo')->label('Matrícula'),
                TextColumn::make('aluno.pessoa.nome')->label('Aluno')->searchable()
                    ->formatStateUsing(fn ($state, Matricula $r) => $r->aluno->nome()),
                TextColumn::make('aluno.pessoa.data_nascimento')->label('Nascimento')->date('d/m/Y'),
                TextColumn::make('data_enturmacao')->label('Enturmado em')->date('d/m/Y'),
                TextColumn::make('situacao')->label('Situação')->badge()
                    ->formatStateUsing(fn ($state) => Edu::SITUACOES_MATRICULA[$state] ?? $state)
                    ->color(fn ($state) => $state === 'cursando' ? 'success' : 'gray'),
            ])
            ->filters([SelectFilter::make('situacao')->options(Edu::SITUACOES_MATRICULA)->default('cursando')])
            ->headerActions([
                Action::make('enturmar')->label('Enturmar alunos')->icon(Heroicon::OutlinedUserPlus)
                    ->visible(fn () => auth()->user()->can('edu.matriculas.gerenciar'))
                    ->modalDescription(fn () => 'Vagas disponíveis: '.$this->turma()->vagasDisponiveis())
                    ->schema([
                        CheckboxList::make('matriculas')->label('Matrículas sem turma (mesma escola, ano e série)')
                            ->options(fn () => Matricula::query()->with('aluno.pessoa')
                                ->where('situacao', 'cursando')->whereNull('turma_id')
                                ->where('escola_id', $this->turma()->escola_id)
                                ->where('ano_letivo_id', $this->turma()->ano_letivo_id)
                                ->where('serie_id', $this->turma()->serie_id)
                                ->get()->mapWithKeys(fn (Matricula $m) => [$m->id => "{$m->aluno->nome()} ({$m->codigo})"]))
                            ->required()->columns(2)->bulkToggleable()
                            ->noSearchResultsMessage('Nenhuma matrícula aguardando turma.'),
                    ])
                    ->action(function (array $data) {
                        $ok = 0;
                        foreach (Matricula::findMany($data['matriculas']) as $m) {
                            try {
                                app(GestaoMatricula::class)->enturmar($m, $this->turma()->id);
                                $ok++;
                            } catch (ValidationException $e) {
                                Notification::make()->title(collect($e->errors())->flatten()->first())->danger()->send();
                                break;
                            }
                        }
                        Notification::make()->title("{$ok} aluno(s) enturmado(s).")->success()->send();
                    }),
            ])
            ->recordActions([
                Action::make('retirar')->label('Retirar da turma')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                    ->visible(fn (Matricula $r) => $r->situacao === 'cursando' && auth()->user()->can('edu.matriculas.gerenciar'))
                    ->requiresConfirmation()
                    ->action(fn (Matricula $record) => app(GestaoMatricula::class)->enturmar($record, null)),
            ]);
    }

    private function turma(): Turma
    {
        return $this->getOwnerRecord();
    }

    public static function canViewForRecord($ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->canAny(['edu.alunos.visualizar', 'edu.matriculas.gerenciar']) ?? false;
    }
}
