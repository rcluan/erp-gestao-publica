<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Acompanhamentos\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Modules\AssistenciaSocial\Filament\Resources\Acompanhamentos\AcompanhamentoResource;
use Modules\AssistenciaSocial\Filament\Resources\Atendimentos\AtendimentoResource;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\ProntuarioResource;
use Modules\AssistenciaSocial\Models\Acompanhamento;

class EditAcompanhamento extends EditRecord
{
    protected static string $resource = AcompanhamentoResource::class;

    public function getTitle(): string
    {
        $a = $this->getRecord();

        return ($a->servico === 'paefi' ? 'PAEFI' : 'PAIF').' — '.$a->prontuario->rotulo();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('registrar')->label('Registrar atendimento')->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->visible(fn (Acompanhamento $record) => $record->situacao === 'em_andamento' && AtendimentoResource::canCreate())
                ->url(fn (Acompanhamento $record) => AtendimentoResource::getUrl('create', ['pessoa' => $record->prontuario->familia->responsavel_id, 'tipo' => 'acompanhamento'])),
            Action::make('prontuario')->label('Prontuário')->icon(Heroicon::OutlinedFolderOpen)->color('gray')
                ->url(fn (Acompanhamento $record) => ProntuarioResource::getUrl('view', ['record' => $record->prontuario_id])),
            AcompanhamentoResource::acaoDesligar(),
        ];
    }
}
