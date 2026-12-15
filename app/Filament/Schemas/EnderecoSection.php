<?php

namespace App\Filament\Schemas;

use App\Filament\Admin\Resources\Tenants\Schemas\TenantForm;
use App\Models\Endereco;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

/** Bloco de endereço reutilizável (relação morphOne "endereco"). */
class EnderecoSection
{
    public static function make(string $titulo = 'Endereço'): Section
    {
        return Section::make($titulo)
            ->relationship('endereco')
            ->columns(6)->columnSpanFull()
            ->schema([
                TextInput::make('cep')->label('CEP')->mask('99999-999')->columnSpan(1),
                TextInput::make('logradouro')->columnSpan(4),
                TextInput::make('numero')->label('Número')->columnSpan(1),
                TextInput::make('complemento')->columnSpan(2),
                TextInput::make('bairro')->columnSpan(2),
                Select::make('zona')->options(Endereco::ZONAS)->columnSpan(2),
                TextInput::make('municipio')->label('Município')
                    ->default(fn () => tenant('municipio_nome'))->columnSpan(3),
                TextInput::make('municipio_ibge')->label('Cód. IBGE')->length(7)->numeric()
                    ->default(fn () => tenant('municipio_ibge'))->columnSpan(1),
                Select::make('uf')->label('UF')->options(array_combine(TenantForm::UFS, TenantForm::UFS))
                    ->default(fn () => tenant('uf'))->columnSpan(2),
                TextInput::make('referencia')->label('Ponto de referência')->columnSpanFull(),
            ]);
    }
}
