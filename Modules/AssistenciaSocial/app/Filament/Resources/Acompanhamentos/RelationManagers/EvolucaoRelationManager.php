<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Acompanhamentos\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Modules\AssistenciaSocial\Filament\Resources\Atendimentos\AtendimentoResource;

/** Evolução do acompanhamento: atendimentos do tipo "acompanhamento" ligados ao plano. */
class EvolucaoRelationManager extends RelationManager
{
    protected static string $relationship = 'evolucao';

    protected static ?string $title = 'Evolução (atendimentos de acompanhamento)';

    protected static ?string $modelLabel = 'atendimento';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return AtendimentoResource::table($table)->filters([])->toolbarActions([])
            ->emptyStateHeading('Nenhum atendimento de acompanhamento ainda')
            ->emptyStateDescription('Registre atendimentos do tipo "acompanhamento familiar" para esta família nesta unidade.');
    }
}
