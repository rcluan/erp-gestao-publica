<?php

namespace Modules\Educacao\Filament\Widgets;

use App\Support\Modulos\Modulos;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Modules\Educacao\Filament\Resources\Matriculas\MatriculaResource;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Services\Rendimento;

/** Alunos com frequência abaixo do mínimo: base para busca ativa e para o Bolsa Família. */
class AlunosInfrequentes extends TableWidget
{
    protected static ?int $sort = 20;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Modulos::habilitado('educacao.diario') && (auth()->user()?->can('edu.relatorios.visualizar') ?? false);
    }

    public function table(Table $table): Table
    {
        $ano = AnoLetivo::corrente();

        return $table
            ->heading('Alunos com frequência abaixo do mínimo')
            ->description('Considere busca ativa e comunicação com a família e o CRAS.')
            ->query(fn () => Matricula::query()->visiveisPara(auth()->user())
                ->with(['aluno.pessoa', 'escola', 'turma'])
                ->where('situacao', 'cursando')
                ->when($ano, fn ($query) => $query->where('ano_letivo_id', $ano->id)->whereIn('id', Rendimento::idsInfrequentes($ano)), fn ($query) => $query->whereRaw('false')))
            ->columns([
                TextColumn::make('aluno.pessoa.nome')->label('Aluno')->formatStateUsing(fn ($state, Matricula $record) => $record->aluno->nome()),
                TextColumn::make('escola.nome')->label('Escola'),
                TextColumn::make('turma.nome')->label('Turma')->placeholder('—'),
                TextColumn::make('frequencia')->label('Frequência')->badge()->color('danger')
                    ->state(fn (Matricula $record) => Rendimento::de($record)->frequencia()['percentual'])
                    ->formatStateUsing(fn ($state) => $state !== null ? number_format($state, 1, ',', '').'%' : '—'),
                IconColumn::make('aluno.beneficiario_bolsa_familia')->label('Bolsa Família')->boolean(),
            ])
            ->recordUrl(fn (Matricula $record) => MatriculaResource::getUrl('view', ['record' => $record]))
            ->paginated([5, 10, 25])->defaultPaginationPageOption(5)
            ->emptyStateHeading('Nenhum aluno abaixo da frequência mínima');
    }
}
