<?php

namespace App\Filament\App\Resources\Users\Schemas;

use App\Models\Perfil;
use App\Rules\Cpf;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Dados do servidor')->columns(3)->columnSpanFull()->schema([
                TextInput::make('name')->label('Nome completo')->required()->maxLength(255)->columnSpan(2),
                TextInput::make('cpf')->label('CPF')->mask('999.999.999-99')->rule(new Cpf)
                    ->unique(ignoreRecord: true),
                TextInput::make('email')->label('E-mail')->email()->required()->unique(ignoreRecord: true),
                TextInput::make('matricula')->label('Matrícula'),
                TextInput::make('cargo'),
            ]),

            Section::make('Lotação e acesso')->columns(2)->columnSpanFull()->schema([
                Select::make('unidade_id')->label('Unidade de lotação')
                    ->relationship('unidade', 'nome')->searchable()->preload(),
                Select::make('unidades')->label('Unidades em que atua')
                    ->relationship('unidades', 'nome')->multiple()->preload()
                    ->helperText('Restringe a visão de atendimentos às unidades selecionadas (módulos).'),
                Select::make('roles')->label('Perfis de acesso')
                    ->relationship('roles', 'rotulo', fn ($query) => $query->disponiveis())
                    ->getOptionLabelFromRecordUsing(fn (Perfil $record) => $record->nomeExibicao())
                    ->multiple()->preload()->required(),
                Toggle::make('ativo')->default(true)->inline(false)
                    ->helperText('Usuários não são excluídos: inative para bloquear o acesso.'),
            ]),

            Section::make('Senha')->columnSpanFull()->schema([
                TextInput::make('password')->label('Senha')->password()->revealable()
                    ->minLength(8)
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Deixe em branco para manter a atual.' : null),
            ]),
        ]);
    }
}
