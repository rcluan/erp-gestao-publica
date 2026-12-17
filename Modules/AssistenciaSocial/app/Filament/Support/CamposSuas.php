<?php

namespace Modules\AssistenciaSocial\Filament\Support;

use App\Models\Familia;
use App\Models\Pessoa;
use App\Models\Unidade;
use Filament\Forms\Components\Select;
use Modules\AssistenciaSocial\Support\Suas;

/** Campos comuns aos formulários do SUAS. */
final class CamposSuas
{
    /** Unidade socioassistencial (só as do usuário, salvo quem vê a rede toda). */
    public static function unidade(string $campo = 'unidade_id'): Select
    {
        return Select::make($campo)->label('Unidade')->required()->live()
            ->options(fn () => Suas::unidades()->pluck('nome', 'id'))
            ->default(fn () => Suas::unidadePadrao());
    }

    /** Serviço, filtrado pelo tipo da unidade escolhida (CRAS, CREAS, Centro POP). */
    public static function servico(string $campoUnidade = 'unidade_id'): Select
    {
        return Select::make('servico')->label('Serviço')->required()
            ->options(fn ($get) => Suas::servicosDaUnidade(Unidade::find($get($campoUnidade))));
    }

    public static function pessoa(string $campo = 'pessoa_id', string $rotulo = 'Pessoa atendida'): Select
    {
        return Select::make($campo)->label($rotulo)->required()->searchable()
            ->getSearchResultsUsing(fn (string $search) => self::buscarPessoas($search))
            ->getOptionLabelUsing(fn ($value) => self::rotuloPessoa(Pessoa::with('familia')->find($value)))
            ->helperText('Busque por nome, CPF ou NIS. Quem não estiver no cadastro único deve ser cadastrado(a) antes, em Pessoas.');
    }

    public static function familia(string $campo = 'familia_id'): Select
    {
        return Select::make($campo)->label('Família')->required()->searchable()
            ->getSearchResultsUsing(fn (string $search) => Familia::with('responsavel')->buscar($search)->limit(30)->get()
                ->mapWithKeys(fn (Familia $f) => [$f->id => $f->rotulo()])->all())
            ->getOptionLabelUsing(fn ($value) => Familia::with('responsavel')->find($value)?->rotulo())
            ->helperText('Busque pelo nº da família, código do CadÚnico ou nome do responsável.');
    }

    /** @return array<int, string> */
    public static function buscarPessoas(string $termo): array
    {
        $t = trim($termo);
        $digitos = preg_replace('/\D/', '', $t);

        return Pessoa::with('familia')
            ->where(fn ($q) => $q->where('nome', 'ilike', "%{$t}%")->orWhere('nome_social', 'ilike', "%{$t}%")
                ->when(strlen($digitos) >= 6, fn ($q) => $q
                    ->orWhereRaw("regexp_replace(coalesce(cpf,''), '\\D', '', 'g') like ?", ["%{$digitos}%"])
                    ->orWhere('nis', 'like', "%{$digitos}%")))
            ->orderBy('nome')->limit(30)->get()
            ->mapWithKeys(fn (Pessoa $p) => [$p->id => self::rotuloPessoa($p)])->all();
    }

    public static function rotuloPessoa(?Pessoa $p): ?string
    {
        if (! $p) {
            return null;
        }

        return $p->nomeExibicao()
            .($p->data_nascimento ? ' · '.$p->data_nascimento->format('d/m/Y') : '')
            .($p->familia_id ? " · Família #{$p->familia_id}" : ' · sem família');
    }
}
