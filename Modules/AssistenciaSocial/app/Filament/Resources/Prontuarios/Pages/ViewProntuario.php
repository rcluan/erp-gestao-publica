<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Prontuarios\Pages;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Modules\AssistenciaSocial\Filament\Resources\Atendimentos\AtendimentoResource;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\ProntuarioResource;
use Modules\AssistenciaSocial\Models\Prontuario;

class ViewProntuario extends ViewRecord
{
    protected static string $resource = ProntuarioResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->getRecord()->registrarAcesso('visualizar'); // LGPD: leitura de dado sensível
    }

    public function getTitle(): string
    {
        return $this->getRecord()->rotulo();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('atendimento')->label('Novo atendimento')->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->visible(fn () => AtendimentoResource::canCreate())
                ->url(fn (Prontuario $record) => AtendimentoResource::getUrl('create', ['pessoa' => $record->familia->responsavel_id])),
            Action::make('imprimir')->label('Imprimir')->icon(Heroicon::OutlinedPrinter)->color('gray')
                ->url(fn (Prontuario $record) => route('social.documento', ['tipo' => 'prontuario', 'id' => $record->id]), shouldOpenInNewTab: true),
            Action::make('arquivar')->label('Arquivar')->icon(Heroicon::OutlinedArchiveBox)->color('gray')
                ->visible(fn (Prontuario $record) => $record->situacao === 'ativo' && ProntuarioResource::canEdit($record))
                ->schema([TextInput::make('motivo_arquivamento')->label('Motivo')->required()->maxLength(200)
                    ->placeholder('Ex.: mudou de município, superação das vulnerabilidades')])
                ->action(fn (Prontuario $record, array $data) => $record->update([...$data, 'situacao' => 'arquivado', 'arquivado_em' => today()]))
                ->successNotificationTitle('Prontuário arquivado.'),
            Action::make('reativar')->label('Reativar')->icon(Heroicon::OutlinedArrowPath)->color('gray')->requiresConfirmation()
                ->visible(fn (Prontuario $record) => $record->situacao === 'arquivado' && ProntuarioResource::canEdit($record))
                ->action(fn (Prontuario $record) => $record->update(['situacao' => 'ativo', 'arquivado_em' => null, 'motivo_arquivamento' => null])),
            EditAction::make(),
        ];
    }
}
