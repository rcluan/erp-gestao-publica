<?php

namespace Modules\AssistenciaSocial\Filament\Widgets;

use App\Support\Modulos\Modulos;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Modules\AssistenciaSocial\Filament\Resources\Beneficios\BeneficioResource;
use Modules\AssistenciaSocial\Filament\Resources\Encaminhamentos\EncaminhamentoResource;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\GrupoScfvResource;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\ProntuarioResource;
use Modules\AssistenciaSocial\Filament\Resources\Visitas\VisitaResource;
use Modules\AssistenciaSocial\Models\Acompanhamento;
use Modules\AssistenciaSocial\Models\Atendimento;
use Modules\AssistenciaSocial\Models\AtividadeColetiva;
use Modules\AssistenciaSocial\Models\Beneficio;
use Modules\AssistenciaSocial\Models\Encaminhamento;
use Modules\AssistenciaSocial\Models\GrupoScfv;
use Modules\AssistenciaSocial\Models\InscricaoScfv;
use Modules\AssistenciaSocial\Models\MedidaSocioeducativa;
use Modules\AssistenciaSocial\Models\Prontuario;
use Modules\AssistenciaSocial\Models\Visita;
use Modules\AssistenciaSocial\Support\Beneficios;
use Modules\AssistenciaSocial\Support\Scfv;
use Modules\AssistenciaSocial\Support\Suas;

/** Indicadores do mês corrente (rede toda ou unidades do usuário). */
class IndicadoresSocial extends StatsOverviewWidget
{
    protected static ?int $sort = 5;

    protected ?string $heading = 'Assistência Social';

    public static function canView(): bool
    {
        return Modulos::habilitado('assistencia-social')
            && (auth()->user()?->canAny(['social.relatorios.visualizar', 'social.prontuario.visualizar']) ?? false);
    }

    protected function getDescription(): ?string
    {
        return now()->translatedFormat('F \d\e Y').(Suas::veTodaRede(auth()->user()) ? ' · toda a rede' : ' · suas unidades');
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $mes = [now()->startOfMonth(), now()->endOfMonth()];

        $atendimentos = Atendimento::visiveisPara($user)->whereBetween('data', $mes);
        $total = (clone $atendimentos)->count();
        $familias = (clone $atendimentos)->distinct()->count('familia_id');
        $acolhidas = (clone $atendimentos)->where('tipo', 'acolhida')->count();
        $prontuarios = Prontuario::visiveisPara($user)->where('situacao', 'ativo')->count();
        $acompanhamentos = Acompanhamento::visiveisPara($user)->where('situacao', 'em_andamento')->get(['servico'])->countBy('servico');
        $mse = MedidaSocioeducativa::visiveisPara($user)->where('situacao', 'em_cumprimento')->count();
        $novos = Prontuario::visiveisPara($user)->whereBetween('aberto_em', $mes)->count();
        $aguardando = Encaminhamento::visiveisPara($user)->where('situacao', 'aguardando');
        $atrasados = (clone $aguardando)->whereDate('prazo_retorno', '<', today())->count();
        $visitas = Visita::visiveisPara($user)->where('situacao', 'agendada')->whereBetween('prevista_para', [today(), today()->addDays(7)->endOfDay()])->count();
        $coletivas = AtividadeColetiva::visiveisPara($user)->whereBetween('data', $mes)->count();

        return [
            Stat::make('Atendimentos no mês', $total)->description("{$familias} famílias · {$acolhidas} acolhidas")->icon('heroicon-o-chat-bubble-left-right'),
            Stat::make('Prontuários ativos', $prontuarios)->description("{$novos} abertos no mês")->icon('heroicon-o-folder-open')
                ->url(ProntuarioResource::canViewAny() ? ProntuarioResource::getUrl() : null),
            Stat::make('Famílias em acompanhamento', $acompanhamentos->sum())
                ->description('PAIF '.($acompanhamentos['paif'] ?? 0).' · PAEFI '.($acompanhamentos['paefi'] ?? 0).' · MSE em cumprimento '.$mse)
                ->icon('heroicon-o-clipboard-document-check'),
            Stat::make('Encaminhamentos aguardando retorno', (clone $aguardando)->count())
                ->description($atrasados ? "{$atrasados} com prazo vencido" : 'Nenhum com prazo vencido')
                ->color($atrasados ? 'warning' : 'success')->icon('heroicon-o-arrow-top-right-on-square')
                ->url(EncaminhamentoResource::canViewAny() ? EncaminhamentoResource::getUrl() : null),
            Stat::make('Visitas nos próximos 7 dias', $visitas)->description("{$coletivas} atividades coletivas no mês")->icon('heroicon-o-home-modern')
                ->url(VisitaResource::canViewAny() ? VisitaResource::getUrl() : null),
            ...$this->scfv($user),
            ...$this->beneficios($user, $mes),
        ];
    }

    /** Participantes do SCFV e público prioritário sobre a capacidade dos grupos (meta da Res. CNAS 1/2013). */
    private function scfv($user): array
    {
        if (! Modulos::habilitado('assistencia-social.scfv')) {
            return [];
        }
        $grupos = GrupoScfv::visiveisPara($user)->where('ativo', true);
        $capacidade = (int) (clone $grupos)->sum('capacidade');
        $inscricoes = InscricaoScfv::where('situacao', 'ativa')->whereIn('grupo_id', (clone $grupos)->select('id'));
        $ativos = (clone $inscricoes)->count();
        $prioritarios = (clone $inscricoes)->where('prioritario', true)->count();
        $percentual = $capacidade ? round(100 * $prioritarios / $capacidade) : null;

        return [
            Stat::make('SCFV: participantes', "{$ativos}".($capacidade ? " / {$capacidade}" : ''))
                ->description($percentual === null ? 'Nenhum grupo ativo'
                    : "Público prioritário: {$prioritarios} ({$percentual}% da capacidade; meta ".Scfv::META_PRIORITARIO.'%)')
                ->color($percentual !== null && $percentual < Scfv::META_PRIORITARIO ? 'warning' : 'success')->icon('heroicon-o-user-group')
                ->url(GrupoScfvResource::canViewAny() ? GrupoScfvResource::getUrl() : null),
        ];
    }

    /** Pedidos em andamento e o que foi concedido no mês. */
    private function beneficios($user, array $mes): array
    {
        if (! Modulos::habilitado('assistencia-social.beneficios') || ! $user->canAny(BeneficioResource::PERMISSOES)) {
            return [];
        }
        $base = Beneficio::visiveisPara($user);
        $emAnalise = (clone $base)->whereIn('situacao', Beneficios::EM_ANALISE)->count();
        $aEntregar = (clone $base)->where('situacao', 'deferido')->count();
        $concedidos = (clone $base)->whereIn('situacao', Beneficios::CONCEDIDAS)->whereBetween('decidido_em', $mes);
        $quantidade = (clone $concedidos)->count();
        $valor = (float) (clone $concedidos)->sum('valor_concedido');

        return [
            Stat::make('Benefícios eventuais em andamento', $emAnalise + $aEntregar)
                ->description("{$emAnalise} em análise · {$aEntregar} a entregar · {$quantidade} concedidos no mês".($valor ? ' ('.Beneficios::moeda($valor).')' : ''))
                ->color($emAnalise ? 'warning' : 'success')->icon('heroicon-o-gift')
                ->url(BeneficioResource::canViewAny() ? BeneficioResource::getUrl() : null),
        ];
    }
}
