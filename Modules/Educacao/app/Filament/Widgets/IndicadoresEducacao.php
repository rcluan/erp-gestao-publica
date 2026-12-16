<?php

namespace Modules\Educacao\Filament\Widgets;

use App\Support\Modulos\Modulos;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Modules\Educacao\Actions\TransporteEscolar;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Turma;
use Modules\Educacao\Services\Rendimento;

/** Indicadores da rede (ou das escolas do usuário) no ano letivo corrente. */
class IndicadoresEducacao extends StatsOverviewWidget
{
    protected static ?int $sort = 10;

    protected ?string $heading = 'Educação';

    public static function canView(): bool
    {
        return Modulos::habilitado('educacao') && (auth()->user()?->can('edu.relatorios.visualizar') ?? false);
    }

    protected function getDescription(): ?string
    {
        $ano = AnoLetivo::corrente();

        return $ano ? "Ano letivo {$ano->ano}".(auth()->user()->can('edu.rede.todas') ? ' · toda a rede' : ' · suas escolas') : 'Nenhum ano letivo aberto';
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $ano = AnoLetivo::corrente();
        if (! $ano) {
            return [];
        }

        $matriculas = Matricula::visiveisPara($user)->where('ano_letivo_id', $ano->id)->where('situacao', 'cursando');
        $ativas = (clone $matriculas)->count();
        $semTurma = (clone $matriculas)->whereNull('turma_id')->count();
        $vagas = (int) Turma::visiveisPara($user)->where('ano_letivo_id', $ano->id)->where('ativo', true)->sum('vagas');
        $infrequentes = (clone $matriculas)->whereIn('id', Rendimento::idsInfrequentes($ano))->count();
        $bolsa = (clone $matriculas)->whereHas('aluno', fn ($query) => $query->where('beneficiario_bolsa_familia', true))->count();
        $transporte = (clone $matriculas)->where('utiliza_transporte', true)->count();
        $semRota = app(TransporteEscolar::class)->semRota($ano, Matricula::visiveisPara($user))->count();
        $escolas = Escola::visiveisPara($user)->where('ativo', true)->count();

        $ocupacao = $vagas ? round(($ativas - $semTurma) * 100 / $vagas) : null;

        return [
            Stat::make('Matrículas ativas', number_format($ativas, 0, ',', '.'))
                ->description("{$escolas} escola(s)")->icon('heroicon-o-academic-cap'),
            Stat::make('Ocupação das turmas', $ocupacao !== null ? "{$ocupacao}%" : '—')
                ->description(($ativas - $semTurma)." alunos em {$vagas} vagas")
                ->color($ocupacao !== null && $ocupacao > 95 ? 'danger' : 'success'),
            Stat::make('Aguardando turma', $semTurma)
                ->description('matrículas sem enturmação')->color($semTurma ? 'warning' : 'success'),
            Stat::make('Abaixo da frequência mínima', $infrequentes)
                ->description('mínimo de '.number_format((float) $ano->frequencia_minima, 0).'% no ano')->color($infrequentes ? 'danger' : 'success'),
            Stat::make('Bolsa Família', $bolsa)->description('estudantes beneficiários'),
            Stat::make('Transporte escolar', $transporte)
                ->description($semRota ? "{$semRota} sem rota definida" : 'todos com rota definida')->color($semRota ? 'warning' : 'success'),
        ];
    }
}
