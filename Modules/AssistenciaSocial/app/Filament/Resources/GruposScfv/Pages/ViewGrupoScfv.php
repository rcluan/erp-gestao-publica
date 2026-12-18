<?php

namespace Modules\AssistenciaSocial\Filament\Resources\GruposScfv\Pages;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\GrupoScfvResource;
use Modules\AssistenciaSocial\Models\GrupoScfv;

class ViewGrupoScfv extends ViewRecord
{
    protected static string $resource = GrupoScfvResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->nome;
    }

    public function getSubheading(): ?string
    {
        $g = $this->getRecord();

        return collect([$g->faixaRotulo(), $g->unidade?->nome, $g->executor, $g->horario()])->filter()->implode(' · ');
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('frequencia')->label('Frequência do mês')
                    ->schema([TextInput::make('mes')->label('Mês')->type('month')->required()->default(now()->format('Y-m'))])
                    ->action(fn (GrupoScfv $record, array $data) => $this->js('window.open('.json_encode(
                        route('social.documento', ['tipo' => 'scfv-frequencia', 'id' => $record->id, 'mes' => $data['mes']])
                    ).", '_blank')")),
                Action::make('participantes')->label('Relação de participantes (SISC)')
                    ->visible(fn () => auth()->user()->can('social.scfv.gerenciar'))
                    ->url(fn (GrupoScfv $record) => route('social.documento', ['tipo' => 'scfv-participantes', 'id' => $record->id]), shouldOpenInNewTab: true),
            ])->label('Imprimir')->icon(Heroicon::OutlinedPrinter)->button()->color('gray'),
            EditAction::make(),
        ];
    }
}
