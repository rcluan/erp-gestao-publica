<?php

namespace Modules\Educacao\Filament\Resources\Rotas\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;
use Modules\Educacao\Actions\TransporteEscolar;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Rota;
use Modules\Educacao\Models\RotaAluno;

/** Alunos transportados na rota. */
class AlunosRotaRelationManager extends RelationManager
{
    protected static string $relationship = 'alunos';

    protected static ?string $inverseRelationship = 'rota';

    protected static ?string $title = 'Alunos transportados';

    protected static ?string $modelLabel = 'aluno';

    public function isReadOnly(): bool
    {
        return ! auth()->user()->can('edu.transporte.gerenciar');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('ponto_embarque')->label('Ponto de embarque')->maxLength(150)]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['matricula.aluno.pessoa', 'matricula.escola', 'matricula.turma']))
            ->description(fn () => 'Ocupação: '.$this->rota()->alunosAtivos()->count().($this->rota()->veiculo ? ' de '.$this->rota()->capacidade().' lugares' : ' (sem veículo definido)'))
            ->columns([
                TextColumn::make('matricula.aluno.pessoa.nome')->label('Aluno')->searchable()
                    ->formatStateUsing(fn ($state, RotaAluno $record) => $record->matricula->aluno->nome()),
                TextColumn::make('matricula.escola.nome')->label('Escola'),
                TextColumn::make('matricula.turma.nome')->label('Turma')->placeholder('—'),
                TextColumn::make('ponto_embarque')->label('Embarque')->placeholder('—'),
                TextColumn::make('matricula.situacao')->label('Matrícula')->badge()
                    ->color(fn ($state) => $state === 'cursando' ? 'success' : 'gray'),
            ])
            ->headerActions([
                Action::make('incluir')->label('Incluir aluno')->icon(Heroicon::OutlinedUserPlus)
                    ->visible(fn () => auth()->user()->can('edu.transporte.gerenciar'))
                    ->schema([
                        Select::make('matricula_id')->label('Aluno (matrícula ativa nas escolas da rota)')->required()->searchable()
                            ->getSearchResultsUsing(fn (string $search) => $this->matriculasDisponiveis()
                                ->whereHas('aluno', fn ($query) => $query->buscar($search))->limit(30)->get()
                                ->mapWithKeys(fn (Matricula $m) => [$m->id => $this->rotulo($m)]))
                            ->options(fn () => $this->matriculasDisponiveis()->where('utiliza_transporte', true)->whereDoesntHave('rotas')->limit(50)->get()
                                ->mapWithKeys(fn (Matricula $m) => [$m->id => $this->rotulo($m)]))
                            ->helperText('A lista inicial mostra quem declarou usar transporte e ainda não tem rota. Digite para buscar outros alunos.'),
                        TextInput::make('ponto_embarque')->label('Ponto de embarque')->maxLength(150),
                    ])
                    ->action(function (array $data, Action $action) {
                        try {
                            app(TransporteEscolar::class)->vincular($this->rota(), Matricula::findOrFail($data['matricula_id']), $data['ponto_embarque'] ?? null);
                        } catch (ValidationException $e) {
                            throw ValidationException::withMessages(['mountedActions.0.data.matricula_id' => $e->errors()['matricula_id'] ?? collect($e->errors())->flatten()->all()]);
                        }
                    })
                    ->successNotificationTitle('Aluno incluído na rota.'),
            ])
            ->recordActions([
                EditAction::make()->label('Embarque'),
                DeleteAction::make()->label('Retirar'),
            ]);
    }

    private function rota(): Rota
    {
        return $this->getOwnerRecord();
    }

    private function matriculasDisponiveis()
    {
        return Matricula::with(['aluno.pessoa', 'escola'])
            ->where('situacao', 'cursando')->where('ano_letivo_id', $this->rota()->ano_letivo_id)
            ->whereIn('escola_id', $this->rota()->escolas()->select('edu_escolas.id'))
            ->whereNotIn('id', $this->rota()->alunos()->select('matricula_id'));
    }

    private function rotulo(Matricula $m): string
    {
        return "{$m->aluno->nome()} — {$m->escola->nome} ({$m->codigo})";
    }

    public static function canViewForRecord($ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->canAny(['edu.transporte.gerenciar', 'edu.relatorios.visualizar']) ?? false;
    }
}
