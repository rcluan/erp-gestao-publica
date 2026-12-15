<?php

namespace App\Filament\App\Resources\Unidades\Schemas;

use App\Models\Unidade;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UnidadeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->columnSpanFull()->schema([
                TextInput::make('nome')->required()->maxLength(255)->columnSpan(2),
                TextInput::make('sigla')->maxLength(30),
                Select::make('tipo')->options(Unidade::TIPOS)->default('departamento')->required(),
                Select::make('parent_id')->label('Subordinada a')
                    ->relationship('parent', 'nome', fn ($query, ?Unidade $record) => $query->when($record, fn ($q) => $q->whereKeyNot($record->getKey())))
                    ->searchable()->preload(),
                TextInput::make('cnpj')->label('CNPJ')->mask('99.999.999/9999-99'),
                TextInput::make('codigo_externo')->label('Código externo')
                    ->helperText('Código no sistema federal: CadSUAS (CRAS/CREAS), INEP (escola), CNES (saúde).'),
                Toggle::make('ativo')->default(true)->inline(false),
            ]),
        ]);
    }
}
