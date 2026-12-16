<?php

namespace Modules\Educacao\Filament\Resources\EstoqueMovimentos\Pages;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use Modules\Educacao\Actions\AlimentacaoEscolar;
use Modules\Educacao\Filament\Resources\EstoqueMovimentos\EstoqueMovimentoResource;
use Modules\Educacao\Filament\Support\Locais;
use Modules\Educacao\Models\Fornecedor;
use Modules\Educacao\Models\Genero;
use Modules\Educacao\Support\Edu;

class ListEstoqueMovimentos extends ListRecords
{
    protected static string $resource = EstoqueMovimentoResource::class;

    private function generos(): array
    {
        return Genero::where('ativo', true)->orderBy('nome')->get()->mapWithKeys(fn (Genero $g) => [$g->id => $g->rotulo()])->all();
    }

    private function local(): Select
    {
        return Select::make('local')->label('Local')->required()->options(fn () => Locais::opcoes())
            ->default(fn () => Locais::podeCentral() ? Locais::CENTRAL : array_key_first(Locais::opcoes()));
    }

    /** Executa a regra e devolve os erros no campo do modal. */
    private function executar(callable $fn): void
    {
        try {
            $fn(app(AlimentacaoEscolar::class));
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(collect($e->errors())->mapWithKeys(fn ($m, $c) => ["mountedActions.0.data.{$c}" => $m])->all());
        }
    }

    protected function getHeaderActions(): array
    {
        $gerencia = fn () => auth()->user()->can('edu.alimentacao.gerenciar');

        return [
            Action::make('saldo')->label('Posição de estoque')->icon(Heroicon::OutlinedPrinter)->color('gray')
                ->schema([$this->local()])
                ->action(fn (array $data) => $this->js('window.open('.json_encode(route('educacao.relatorio', ['tipo' => 'estoque', 'local' => $data['local']])).", '_blank')")),
            ActionGroup::make([
                Action::make('entrada')->label('Entrada (compra / recebimento)')->icon(Heroicon::OutlinedArrowDownTray)->visible($gerencia)
                    ->modalWidth('3xl')
                    ->schema([
                        $this->local(),
                        Select::make('genero_id')->label('Gênero')->options(fn () => $this->generos())->required()->searchable(),
                        TextInput::make('quantidade')->numeric()->minValue(0.001)->required(),
                        DatePicker::make('data')->required()->default(now())->maxDate(now()),
                        Select::make('fonte')->label('Fonte do recurso')->options(Edu::FONTES_RECURSO)->required()->default('pnae'),
                        TextInput::make('valor_total')->label('Valor total (R$)')->numeric()->minValue(0),
                        Select::make('fornecedor_id')->label('Fornecedor')->searchable()
                            ->options(fn () => Fornecedor::where('ativo', true)->orderBy('nome')->get()
                                ->mapWithKeys(fn (Fornecedor $f) => [$f->id => $f->nome.($f->agricultura_familiar ? ' (agricultura familiar)' : '')])),
                        TextInput::make('documento')->label('Nota fiscal / guia')->maxLength(60),
                        DatePicker::make('validade')->label('Validade do lote'),
                    ])
                    ->action(fn (array $data) => $this->executar(fn (AlimentacaoEscolar $a) => $a->entrada(auth()->user(),
                        ['escola_id' => Locais::validar($data['local']), ...collect($data)->except('local')->all()])))
                    ->successNotificationTitle('Entrada registrada.'),
                Action::make('saida')->label('Consumo / perda')->icon(Heroicon::OutlinedArrowUpTray)
                    ->schema([
                        $this->local(),
                        Select::make('genero_id')->label('Gênero')->options(fn () => $this->generos())->required()->searchable(),
                        TextInput::make('quantidade')->numeric()->minValue(0.001)->required(),
                        Select::make('tipo')->options(['consumo' => 'Consumo', 'perda' => 'Perda / vencimento'])->required()->default('consumo'),
                        DatePicker::make('data')->required()->default(now())->maxDate(now()),
                        TextInput::make('observacao')->label('Observação'),
                    ])
                    ->action(fn (array $data) => $this->executar(fn (AlimentacaoEscolar $a) => $a->saida(auth()->user(), Locais::validar($data['local']),
                        (int) $data['genero_id'], (float) $data['quantidade'], $data['tipo'], $data['data'], $data['observacao'] ?? null)))
                    ->successNotificationTitle('Saída registrada.'),
                Action::make('transferencia')->label('Transferência entre locais')->icon(Heroicon::OutlinedArrowsRightLeft)->visible($gerencia)
                    ->schema([
                        $this->local()->label('Origem'),
                        Select::make('destino')->label('Destino')->options(fn () => Locais::opcoes())->required()->different('local'),
                        Select::make('genero_id')->label('Gênero')->options(fn () => $this->generos())->required()->searchable(),
                        TextInput::make('quantidade')->numeric()->minValue(0.001)->required(),
                        DatePicker::make('data')->required()->default(now())->maxDate(now()),
                        TextInput::make('documento')->label('Guia de remessa')->maxLength(60),
                    ])
                    ->action(fn (array $data) => $this->executar(fn (AlimentacaoEscolar $a) => $a->transferir(auth()->user(), Locais::validar($data['local']),
                        Locais::validar($data['destino']), (int) $data['genero_id'], (float) $data['quantidade'], $data['data'], $data['documento'] ?? null)))
                    ->successNotificationTitle('Transferência registrada.'),
                Action::make('inventario')->label('Ajuste de inventário')->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->schema([
                        $this->local(),
                        Select::make('genero_id')->label('Gênero')->options(fn () => $this->generos())->required()->searchable(),
                        TextInput::make('quantidade')->label('Quantidade contada')->numeric()->minValue(0)->required(),
                        TextInput::make('observacao')->label('Motivo'),
                    ])
                    ->action(fn (array $data) => $this->executar(fn (AlimentacaoEscolar $a) => $a->ajustar(auth()->user(), Locais::validar($data['local']),
                        (int) $data['genero_id'], (float) $data['quantidade'], $data['observacao'] ?? null)))
                    ->successNotificationTitle('Inventário registrado.'),
            ])->label('Registrar movimento')->icon(Heroicon::OutlinedPlus)->button(),
        ];
    }
}
