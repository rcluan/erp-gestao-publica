<?php

namespace App\Filament\App\Resources\Pessoas\Schemas;

use App\Filament\Schemas\EnderecoSection;
use App\Models\Familia;
use App\Models\Municipio;
use App\Models\Pessoa;
use App\Rules\Cpf;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class PessoaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            static::identificacao(),

            Section::make('Documentos e contato')->columns(4)->columnSpanFull()->schema([
                TextInput::make('cpf')->label('CPF')->mask('999.999.999-99')->rule(new Cpf)
                    ->unique(ignoreRecord: true),
                TextInput::make('nis')->label('NIS')->mask('99999999999')
                    ->unique(ignoreRecord: true),
                TextInput::make('cns')->label('Cartão SUS (CNS)')->mask('999999999999999')
                    ->unique(ignoreRecord: true),
                TextInput::make('rg')->label('RG'),
                TextInput::make('telefone')->tel()->mask('(99) 99999-9999'),
                TextInput::make('email')->label('E-mail')->email()->columnSpan(2),
            ]),

            Section::make('Família')->columns(2)->columnSpanFull()->schema([
                // Closures do Filament recebem parâmetros por NOME ($record, $search...) ou por tipo.
                Select::make('familia_id')->label('Família')
                    ->relationship('familia', 'id', modifyQueryUsing: fn (Builder $query) => $query->with('responsavel'))
                    ->getOptionLabelFromRecordUsing(fn (Familia $record) => $record->rotulo())
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search) => Familia::query()->with('responsavel')
                        ->buscar($search)->limit(50)->get()
                        ->mapWithKeys(fn (Familia $f) => [$f->id => $f->rotulo()])->all())
                    ->preload()
                    ->helperText('Busque pelo nº da família, código do CadÚnico ou nome do responsável.'),
                Select::make('parentesco')->label('Relação com o responsável familiar')->options(Pessoa::PARENTESCOS),
            ]),

            EnderecoSection::make(),

            Textarea::make('observacoes')->label('Observações')->columnSpanFull(),
        ]);
    }

    /** Seção de identificação com alerta de duplicidade (reusada em cadastros rápidos de outros módulos). */
    public static function identificacao(): Section
    {
        return Section::make('Identificação')->columns(4)->columnSpanFull()->schema([
            TextInput::make('nome')->label('Nome civil')->required()->maxLength(255)->columnSpan(2)
                ->live(onBlur: true),
            TextInput::make('nome_social')->label('Nome social')->maxLength(255)->columnSpan(2),
            DatePicker::make('data_nascimento')->label('Data de nascimento')->maxDate(now())
                ->live(onBlur: true),
            Select::make('sexo')->options(Pessoa::SEXOS),
            Select::make('raca_cor')->label('Cor/raça')->options(Pessoa::RACAS_CORES),
            Toggle::make('possui_deficiencia')->label('Deficiência, TEA ou altas habilidades')->inline(false)->live(),
            TextInput::make('nome_mae')->label('Nome da mãe')->columnSpan(2)->live(onBlur: true),
            TextInput::make('nome_pai')->label('Nome do pai')->columnSpan(2),
            Select::make('nacionalidade')->options(Pessoa::NACIONALIDADES)->default('brasileira')->required()->live(),
            Select::make('municipio_nascimento_ibge')->label('Município de nascimento')->columnSpan(2)
                ->searchable()->getSearchResultsUsing(fn (string $search) => Municipio::buscar($search))
                ->getOptionLabelUsing(fn ($value) => Municipio::rotuloDe($value))
                ->helperText('Digite o nome (ex.: "crato ce") ou o código IBGE.')
                ->visible(fn (Get $get) => $get('nacionalidade') !== 'estrangeira'),
            TextInput::make('pais_nacionalidade')->label('País de nacionalidade')->maxLength(60)->columnSpan(2)
                ->visible(fn (Get $get) => $get('nacionalidade') === 'estrangeira'),
            CheckboxList::make('deficiencias')->label('Tipos')->options(Pessoa::DEFICIENCIAS)->columns(3)->columnSpanFull()
                ->visible(fn (Get $get) => (bool) $get('possui_deficiencia')),

            // Alerta de possível duplicidade (mesmo nome + nascimento + mãe)
            Text::make(fn (Get $get, ?Pessoa $record) => 'Possível duplicidade: '.self::duplicadas($get, $record)
                ->map(fn (Pessoa $p) => "{$p->nome} (#{$p->id}".($p->cpf ? ", CPF {$p->cpf}" : '').')')->implode('; '))
                ->color('danger')->columnSpanFull()
                ->visible(fn (Get $get, ?Pessoa $record) => self::duplicadas($get, $record)->isNotEmpty()),
            Checkbox::make('confirmo_nao_duplicada')->label('Confirmo que é outra pessoa')
                ->accepted()->dehydrated(false)->columnSpanFull()
                ->visible(fn (Get $get, ?Pessoa $record) => self::duplicadas($get, $record)->isNotEmpty()),
        ]);
    }

    /** Campos mínimos para cadastrar uma pessoa a partir de outro módulo (ex.: novo aluno). */
    public static function cadastroRapido(): array
    {
        return [
            static::identificacao(),
            Section::make('Documentos')->columns(3)->columnSpanFull()->schema([
                TextInput::make('cpf')->label('CPF')->mask('999.999.999-99')->rule(new Cpf)->unique('pessoas', 'cpf'),
                TextInput::make('nis')->label('NIS')->mask('99999999999')->unique('pessoas', 'nis'),
                TextInput::make('telefone')->tel()->mask('(99) 99999-9999'),
            ]),
        ];
    }

    /** Duplicidades só são checadas com nome + data de nascimento preenchidos. */
    public static function duplicadas(Get $get, ?Pessoa $record)
    {
        $nome = (string) $get('nome');
        $nascimento = $get('data_nascimento');

        if (blank($nome) || blank($nascimento)) {
            return collect();
        }

        return Pessoa::possiveisDuplicadas($nome, $nascimento, $get('nome_mae'), $record?->getKey());
    }
}
