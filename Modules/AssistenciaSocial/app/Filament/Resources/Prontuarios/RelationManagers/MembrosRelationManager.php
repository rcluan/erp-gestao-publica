<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers;

use App\Models\Pessoa;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\ProntuarioResource;
use Modules\AssistenciaSocial\Models\ProntuarioMembro;
use Modules\AssistenciaSocial\Support\Suas;

/** Composição familiar com a situação de cada membro (escolaridade, trabalho, renda, benefícios, saúde). */
class MembrosRelationManager extends RelationManager
{
    protected static string $relationship = 'membros';

    protected static ?string $title = 'Composição familiar';

    protected static ?string $modelLabel = 'membro';

    public function isReadOnly(): bool
    {
        return ! ProntuarioResource::canEdit($this->getOwnerRecord());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Select::make('escolaridade')->options(Suas::ESCOLARIDADES),
            Toggle::make('sabe_ler')->label('Sabe ler e escrever')->inline(false),
            Toggle::make('frequenta_escola')->label('Frequenta escola')->inline(false),
            Select::make('trabalho')->label('Trabalho')->options(Suas::TRABALHO),
            TextInput::make('ocupacao')->label('Ocupação')->maxLength(120),
            TextInput::make('renda')->label('Renda mensal (R$)')->numeric()->minValue(0)->prefix('R$'),
            CheckboxList::make('beneficios')->label('Benefícios e transferências de renda')->options(Suas::BENEFICIOS)->columns(2)->columnSpanFull(),
            Toggle::make('gestante')->label('Gestante'),
            Toggle::make('doenca_grave')->label('Doença grave ou dependente de cuidados'),
            Toggle::make('ativo')->label('Faz parte da composição atual'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('pessoa')->orderByDesc('ativo'))
            ->columns([
                TextColumn::make('pessoa.nome')->label('Nome')
                    ->formatStateUsing(fn ($state, ProntuarioMembro $record) => $record->pessoa->nomeExibicao())
                    ->description(fn (ProntuarioMembro $record) => Pessoa::PARENTESCOS[$record->pessoa->parentesco] ?? null),
                TextColumn::make('idade')->state(fn (ProntuarioMembro $record) => $record->pessoa->idade())->suffix(' anos')->placeholder('—'),
                TextColumn::make('escolaridade')->formatStateUsing(fn ($state) => Suas::ESCOLARIDADES[$state] ?? $state)->placeholder('—')->wrap(),
                TextColumn::make('trabalho')->formatStateUsing(fn ($state) => Suas::TRABALHO[$state] ?? $state)->placeholder('—')->wrap(),
                TextColumn::make('renda')->money('BRL')->placeholder('—'),
                TextColumn::make('beneficios')->label('Benefícios')->badge()->placeholder('—')
                    ->formatStateUsing(fn ($state) => Suas::BENEFICIOS[$state] ?? $state),
                TextColumn::make('alertas')->label('Atenção')->badge()->color('warning')->placeholder('—')
                    ->state(fn (ProntuarioMembro $record) => array_values(array_filter([
                        $record->gestante ? 'Gestante' : null,
                        $record->doenca_grave ? 'Cuidados de saúde' : null,
                        $record->pessoa->possui_deficiencia ? 'Deficiência' : null,
                    ]))),
                IconColumn::make('ativo')->label('Na família')->boolean(),
            ])
            ->headerActions([
                Action::make('sincronizar')->label('Atualizar composição')->icon(Heroicon::OutlinedArrowPath)->color('gray')
                    ->visible(fn () => ! $this->isReadOnly())
                    ->tooltip('Inclui quem entrou na família no cadastro único e marca quem saiu.')
                    ->action(fn () => $this->getOwnerRecord()->sincronizarMembros())
                    ->successNotificationTitle('Composição atualizada a partir do cadastro da família.'),
            ])
            ->recordActions([EditAction::make()->label('Situação')])
            ->paginated(false);
    }
}
