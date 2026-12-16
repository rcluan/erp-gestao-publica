<?php

namespace Modules\Educacao\Filament\Resources\Rotas\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Modules\Educacao\Filament\Resources\Rotas\RotaResource;
use Modules\Educacao\Filament\Widgets\PendenciasTransporte;

class ListRotas extends ListRecords
{
    protected static string $resource = RotaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('relatorio')->label('Relatório do transporte')->icon(Heroicon::OutlinedPrinter)->color('gray')
                ->url(fn () => route('educacao.relatorio', ['tipo' => 'transporte']), shouldOpenInNewTab: true)
                ->visible(fn () => auth()->user()->can('edu.relatorios.visualizar')),
            CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [PendenciasTransporte::class];
    }
}
