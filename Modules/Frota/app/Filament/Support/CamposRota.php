<?php

namespace Modules\Frota\Filament\Support;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Modules\Frota\Models\Motorista;
use Modules\Frota\Models\Veiculo;
use Modules\Frota\Support\Frota;

/** Campos de operação comuns a qualquer rota (reaproveitados pelos módulos que estendem a rota). */
class CamposRota
{
    /** @return list<Component> */
    public static function operacao(bool $exigeTurno = false): array
    {
        return [
            Select::make('turno')->options(Frota::TURNOS)->required($exigeTurno),
            TextInput::make('saida_prevista')->label('Saída prevista')->type('time'),
            CheckboxList::make('dias_semana')->label('Dias')->options(Frota::DIAS_SEMANA)->columns(7)->columnSpan(2)
                ->default([1, 2, 3, 4, 5]),
            static::veiculo()->columnSpan(2),
            static::motorista()->columnSpan(2),
            TextInput::make('km_diario')->label('Km por dia (ida e volta)')->numeric()->minValue(0),
            Textarea::make('itinerario')->label('Itinerário / pontos de parada')->rows(3)->columnSpanFull(),
        ];
    }

    public static function veiculo(): Select
    {
        return Select::make('veiculo_id')->label('Veículo')->searchable()
            ->options(fn () => Veiculo::where('ativo', true)->orderBy('placa')->get()->mapWithKeys(fn (Veiculo $v) => [$v->id => $v->rotulo()]));
    }

    public static function motorista(): Select
    {
        return Select::make('motorista_id')->label('Condutor')->searchable()
            ->options(fn () => Motorista::where('ativo', true)->orderBy('nome')->pluck('nome', 'id'));
    }
}
