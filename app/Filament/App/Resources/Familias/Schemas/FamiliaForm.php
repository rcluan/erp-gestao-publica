<?php

namespace App\Filament\App\Resources\Familias\Schemas;

use App\Filament\Schemas\EnderecoSection;
use App\Models\Familia;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;

class FamiliaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Dados da família')->columns(3)->columnSpanFull()->schema([
                TextInput::make('codigo_familiar')->label('Código familiar (CadÚnico)')->maxLength(20)
                    ->unique(ignoreRecord: true),
                DatePicker::make('cadunico_atualizado_em')->label('Última atualização no CadÚnico')->maxDate(now()),
                TextInput::make('renda_familiar_total')->label('Renda familiar total (R$)')->numeric()->minValue(0)->prefix('R$'),
                Text::make(fn (?Familia $record) => $record
                    ? 'Responsável: '.($record->responsavel?->nome ?? 'não definido')
                        .' · Membros: '.$record->membros()->count()
                        .' · Renda per capita: '.(($pc = $record->rendaPerCapita()) !== null ? 'R$ '.number_format($pc, 2, ',', '.') : '—')
                    : 'Após salvar, adicione os membros e defina o responsável familiar.')
                    ->columnSpanFull(),
            ]),

            EnderecoSection::make('Domicílio'),

            Textarea::make('observacoes')->label('Observações')->columnSpanFull(),
        ]);
    }
}
