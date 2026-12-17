<?php

namespace Modules\Educacao\Filament\Resources\Turmas\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Educacao\Models\Profissional;
use Modules\Educacao\Models\Turma;
use Modules\Educacao\Support\Censo;

/**
 * Profissionais da turma: docentes (regente ou por componente), auxiliares, intérpretes...
 * Docentes com login lançam o diário das turmas/componentes atribuídos.
 */
class ProfessoresRelationManager extends RelationManager
{
    protected static string $relationship = 'professores';

    protected static ?string $inverseRelationship = 'turma';

    protected static ?string $title = 'Profissionais da turma';

    protected static ?string $modelLabel = 'profissional';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['profissional.pessoa', 'componente']))
            ->columns([
                TextColumn::make('profissional.pessoa.nome')->label('Profissional')
                    ->formatStateUsing(fn ($state, $record) => $record->profissional->nome()),
                TextColumn::make('funcao')->label('Função')->formatStateUsing(fn ($state) => Censo::FUNCOES_TURMA[$state] ?? $state),
                TextColumn::make('componente.nome')->label('Componente')
                    ->placeholder(fn ($record) => $record->funcao === 'docente' ? 'Regente (todos os componentes)' : '—'),
                TextColumn::make('situacao_funcional')->label('Vínculo')->formatStateUsing(fn ($state) => Censo::SITUACOES_FUNCIONAIS[$state] ?? $state)->placeholder('Não informado'),
            ])
            ->headerActions([
                Action::make('atribuir')->label('Atribuir profissional')->icon(Heroicon::OutlinedPlus)
                    ->visible(fn () => auth()->user()->can('edu.turmas.gerenciar'))
                    ->schema([
                        Select::make('profissional_id')->label('Profissional')->required()->searchable()
                            ->options(fn () => Profissional::with('pessoa')->where('ativo', true)->get()
                                ->sortBy(fn (Profissional $p) => mb_strtolower($p->nome()))
                                ->mapWithKeys(fn (Profissional $p) => [$p->id => $p->nome().($p->user_id ? '' : ' (sem acesso ao sistema)')])),
                        Select::make('funcao')->label('Função')->options(Censo::FUNCOES_TURMA)->default('docente')->required()->live(),
                        Select::make('componente_id')->label('Componente')->placeholder('Regente (todos os componentes)')
                            ->options(fn () => $this->turma()->serie->componentes()->orderBy('nome')->pluck('nome', 'edu_componentes.id'))
                            ->visible(fn (Get $get) => $get('funcao') === 'docente'),
                        Select::make('situacao_funcional')->label('Vínculo / situação funcional')->options(Censo::SITUACOES_FUNCIONAIS),
                    ])
                    ->action(function (array $data) {
                        $componente = $data['funcao'] === 'docente' ? ($data['componente_id'] ?? null) : null;
                        $existe = $this->turma()->professores()->where('profissional_id', $data['profissional_id'])->where('funcao', $data['funcao'])
                            ->where(fn ($q) => $componente ? $q->where('componente_id', $componente) : $q->whereNull('componente_id'))
                            ->exists();
                        if ($existe) {
                            Notification::make()->title('Esta atribuição já existe.')->warning()->send();

                            return;
                        }
                        $this->turma()->professores()->create([...$data, 'componente_id' => $componente]);
                        Notification::make()->title('Profissional atribuído(a).')->success()->send();
                    }),
            ])
            ->recordActions([
                DeleteAction::make()->label('Remover')
                    ->visible(fn () => auth()->user()->can('edu.turmas.gerenciar'))
                    ->authorize(fn () => auth()->user()->can('edu.turmas.gerenciar')),
            ]);
    }

    private function turma(): Turma
    {
        return $this->getOwnerRecord();
    }

    public static function canViewForRecord($ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->canAny(['edu.turmas.gerenciar', 'edu.alunos.visualizar']) ?? false;
    }
}
