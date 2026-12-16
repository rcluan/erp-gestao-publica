<?php

namespace Modules\Educacao\Filament\Resources\Turmas\RelationManagers;

use App\Models\User;
use App\Support\Modulos\Modulos;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Educacao\Models\Turma;

/** Professores da turma: regente (todos os componentes) ou por componente curricular. */
class ProfessoresRelationManager extends RelationManager
{
    protected static string $relationship = 'professores';

    protected static ?string $inverseRelationship = 'turma';

    protected static ?string $title = 'Professores';

    protected static ?string $modelLabel = 'professor';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['professor', 'componente']))
            ->columns([
                TextColumn::make('professor.name')->label('Professor(a)'),
                TextColumn::make('componente.nome')->label('Componente')->placeholder('Regente (todos os componentes)'),
            ])
            ->headerActions([
                Action::make('atribuir')->label('Atribuir professor')->icon(Heroicon::OutlinedPlus)
                    ->visible(fn () => auth()->user()->can('edu.turmas.gerenciar'))
                    ->schema([
                        Select::make('user_id')->label('Professor(a)')->required()->searchable()
                            ->options(fn () => User::permission('edu.diario.lancar')->where('ativo', true)->orderBy('name')->pluck('name', 'id')),
                        Select::make('componente_id')->label('Componente')->placeholder('Regente (todos os componentes)')
                            ->options(fn () => $this->turma()->serie->componentes()->orderBy('nome')->pluck('nome', 'edu_componentes.id')),
                    ])
                    ->action(function (array $data) {
                        $existe = $this->turma()->professores()->where('user_id', $data['user_id'])
                            ->where(fn ($q) => isset($data['componente_id']) ? $q->where('componente_id', $data['componente_id']) : $q->whereNull('componente_id'))
                            ->exists();
                        if ($existe) {
                            Notification::make()->title('Esta atribuição já existe.')->warning()->send();

                            return;
                        }
                        $this->turma()->professores()->create(['user_id' => $data['user_id'], 'componente_id' => $data['componente_id'] ?? null]);
                        Notification::make()->title('Professor(a) atribuído(a).')->success()->send();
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
        return Modulos::habilitado('educacao.diario') && (auth()->user()?->canAny(['edu.turmas.gerenciar', 'edu.alunos.visualizar']) ?? false);
    }
}
