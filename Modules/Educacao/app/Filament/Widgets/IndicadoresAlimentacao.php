<?php

namespace Modules\Educacao\Filament\Widgets;

use App\Support\Modulos\Modulos;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Modules\Educacao\Actions\AlimentacaoEscolar;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Cardapio;
use Modules\Educacao\Models\EstoqueMovimento;
use Modules\Educacao\Models\Refeicao;

/** Indicadores da alimentação escolar para a nutricionista / gestão. */
class IndicadoresAlimentacao extends StatsOverviewWidget
{
    protected static ?int $sort = 15;

    protected ?string $heading = 'Alimentação escolar';

    public static function canView(): bool
    {
        return Modulos::habilitado('educacao.alimentacao') && (auth()->user()?->can('edu.alimentacao.gerenciar') ?? false);
    }

    protected function getStats(): array
    {
        $ano = AnoLetivo::corrente();
        if (! $ano) {
            return [];
        }
        $af = app(AlimentacaoEscolar::class)->agriculturaFamiliar($ano);
        $mes = Refeicao::whereBetween('data', [now()->startOfMonth()->toDateString(), now()->toDateString()])->sum('quantidade');
        $vencendo = EstoqueMovimento::where('tipo', 'entrada')->whereBetween('validade', [now()->toDateString(), now()->addDays(15)->toDateString()])->distinct('genero_id')->count('genero_id');
        $cardapioVigente = Cardapio::whereDate('inicio', '<=', now())->whereDate('fim', '>=', now())->exists();

        return [
            Stat::make('Agricultura familiar (PNAE)', $af['percentual'] !== null ? number_format($af['percentual'], 1, ',', '').'%' : '—')
                ->description('mínimo de '.number_format($af['meta'], 0).'% em '.$ano->ano)
                ->color($af['atingida'] === false ? 'danger' : 'success'),
            Stat::make('Refeições servidas no mês', number_format((int) $mes, 0, ',', '.')),
            Stat::make('Gêneros vencendo em 15 dias', $vencendo)->color($vencendo ? 'warning' : 'success'),
            Stat::make('Cardápio vigente', $cardapioVigente ? 'Sim' : 'Não')->color($cardapioVigente ? 'success' : 'danger'),
        ];
    }
}
