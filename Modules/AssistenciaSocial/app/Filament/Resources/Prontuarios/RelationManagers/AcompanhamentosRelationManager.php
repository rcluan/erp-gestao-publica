<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers;

use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Modules\AssistenciaSocial\Filament\Resources\Acompanhamentos\AcompanhamentoResource;

class AcompanhamentosRelationManager extends RelationManager
{
    protected static string $relationship = 'acompanhamentos';

    protected static ?string $title = 'Acompanhamento PAIF/PAEFI';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return AcompanhamentoResource::table($table)->filters([])->toolbarActions([])
            ->headerActions([
                Action::make('iniciar')->label('Iniciar acompanhamento')
                    ->visible(fn () => AcompanhamentoResource::canCreate() && $this->getOwnerRecord()->situacao === 'ativo')
                    ->url(fn () => AcompanhamentoResource::getUrl('create', ['prontuario' => $this->getOwnerRecord()->id])),
            ]);
    }
}
