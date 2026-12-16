<?php

namespace Modules\Educacao\Filament\Support;

use App\Support\Modulos\Modulos;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use Modules\Educacao\Actions\GestaoMatricula;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Serie;
use Modules\Educacao\Models\Turma;
use Modules\Educacao\Support\Edu;

/** Campos e ações de matrícula reutilizados em várias telas. */
class MatriculaCampos
{
    /** Escola → ano → série → turma (turmas filtradas, com vagas). */
    public static function destino(bool $comAno = true): array
    {
        return array_values(array_filter([
            Select::make('escola_id')->label('Escola')->required()->searchable()->live()
                ->options(fn () => Escola::visiveisPara(auth()->user())->where('ativo', true)->orderBy('nome')->pluck('nome', 'id'))
                ->afterStateUpdated(fn (Set $set) => $set('turma_id', null)),
            $comAno ? Select::make('ano_letivo_id')->label('Ano letivo')->required()->live()
                ->options(fn () => AnoLetivo::where('situacao', '!=', 'encerrado')->orderByDesc('ano')->pluck('ano', 'id'))
                ->default(fn () => AnoLetivo::corrente()?->id)
                ->afterStateUpdated(fn (Set $set) => $set('turma_id', null)) : null,
            Select::make('serie_id')->label('Série / etapa')->required()->live()
                ->options(fn () => Serie::where('ativo', true)->orderBy('ordem')->pluck('nome', 'id'))
                ->afterStateUpdated(fn (Set $set) => $set('turma_id', null)),
            Select::make('turma_id')->label('Turma')->placeholder('Enturmar depois')
                ->options(fn (Get $get, ?Matricula $record) => static::turmasDisponiveis(
                    $get('escola_id'), $get('ano_letivo_id') ?? $record?->ano_letivo_id, $get('serie_id'),
                )),
        ]));
    }

    public static function turmasDisponiveis($escola, $ano, $serie): array
    {
        if (! $escola || ! $ano || ! $serie) {
            return [];
        }

        return Turma::where(['escola_id' => $escola, 'ano_letivo_id' => $ano, 'serie_id' => $serie, 'ativo' => true])
            ->withCount('matriculasAtivas')->orderBy('nome')->get()
            ->mapWithKeys(fn (Turma $t) => [$t->id => sprintf('%s · %s · %d/%d vagas ocupadas', $t->nome, Edu::TURNOS[$t->turno] ?? $t->turno, $t->matriculas_ativas_count, $t->vagas)])
            ->all();
    }

    /** @return list<Action> */
    public static function acoes(): array
    {
        $podeGerenciar = fn (Matricula $r) => $r->situacao === 'cursando' && auth()->user()->can('edu.matriculas.gerenciar');

        return [
            Action::make('enturmar')->label('Enturmar')->icon(Heroicon::OutlinedUserGroup)->visible($podeGerenciar)
                ->fillForm(fn (Matricula $r) => ['turma_id' => $r->turma_id])
                ->schema(fn (Matricula $record) => [
                    Select::make('turma_id')->label('Turma')->placeholder('Sem turma')
                        ->options(static::turmasDisponiveis($record->escola_id, $record->ano_letivo_id, $record->serie_id)),
                ])
                ->action(fn (Matricula $record, array $data) => static::executar(
                    fn () => app(GestaoMatricula::class)->enturmar($record, $data['turma_id'] ?? null), 'Enturmação registrada.')),

            Action::make('transferir')->label('Transferir na rede')->icon(Heroicon::OutlinedArrowsRightLeft)->visible($podeGerenciar)
                ->fillForm(fn (Matricula $r) => ['serie_id' => $r->serie_id, 'data' => now()->toDateString()])
                ->schema([
                    ...static::destino(comAno: false),
                    DatePicker::make('data')->label('Data da transferência')->required(),
                    TextInput::make('motivo')->label('Motivo'),
                ])
                ->action(fn (Matricula $record, array $data) => static::executar(
                    fn () => app(GestaoMatricula::class)->transferir($record, $data, $data['data']), 'Aluno transferido. Nova matrícula criada.')),

            Action::make('encerrar')->label('Registrar saída')->icon(Heroicon::OutlinedArrowRightStartOnRectangle)->color('danger')
                ->visible($podeGerenciar)
                ->schema([
                    Select::make('situacao')->label('Motivo da saída')->required()
                        ->options(collect(Edu::SITUACOES_MATRICULA)->only(Edu::SITUACOES_SAIDA)->all()),
                    DatePicker::make('data_saida')->label('Data')->required()->default(now()),
                    TextInput::make('motivo_saida')->label('Observação (escola de destino, etc.)'),
                ])
                ->action(fn (Matricula $record, array $data) => static::executar(
                    fn () => app(GestaoMatricula::class)->encerrar($record, $data['situacao'], $data['data_saida'], $data['motivo_saida'] ?? null), 'Saída registrada.')),
        ];
    }

    public static function camposNovaMatricula(): array
    {
        return [...static::destino(), Toggle::make('utiliza_transporte')->label('Utiliza transporte escolar')
            ->visible(fn () => Modulos::habilitado('educacao.transporte'))];
    }

    /** Executa a regra de negócio e transforma erros em notificação (ações em modal). */
    public static function executar(callable $fn, string $sucesso): void
    {
        try {
            $fn();
            Notification::make()->title($sucesso)->success()->send();
        } catch (ValidationException $e) {
            Notification::make()->title('Não foi possível concluir')->body(collect($e->errors())->flatten()->implode(' '))->danger()->send();
        }
    }
}
