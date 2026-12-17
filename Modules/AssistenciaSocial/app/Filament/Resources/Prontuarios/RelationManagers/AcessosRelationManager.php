<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\AssistenciaSocial\Models\AcessoProntuario;

/** Quem leu ou imprimiu o prontuário (LGPD). Visível a quem gerencia prontuários. */
class AcessosRelationManager extends RelationManager
{
    protected static string $relationship = 'acessos';

    protected static ?string $title = 'Registro de acessos';

    public function isReadOnly(): bool
    {
        return true;
    }

    public static function canViewForRecord($ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('social.prontuario.gerenciar') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('usuario'))
            ->columns([
                TextColumn::make('created_at')->label('Quando')->dateTime('d/m/Y H:i:s'),
                TextColumn::make('usuario.name')->label('Usuário')->placeholder('—'),
                TextColumn::make('acao')->label('Ação')->formatStateUsing(fn ($state) => AcessoProntuario::ACOES[$state] ?? $state),
                TextColumn::make('ip')->label('IP')->placeholder('—'),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
