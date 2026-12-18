@extends('documentos.layout')
@php
    use App\Models\Pessoa;
    use Modules\AssistenciaSocial\Support\Suas;
    $f = $p->familia;
    $end = $f->endereco;
    $m = $p->moradia ?? [];
    $sim = fn ($v) => $v === null ? '—' : ($v ? 'Sim' : 'Não');
@endphp
@section('conteudo')
<h2>Identificação</h2>
<table class="dados">
    <tr>
        <td colspan="2"><span class="rotulo">Responsável familiar</span>{{ $f->responsavel?->nomeExibicao() ?? '—' }}</td>
        <td><span class="rotulo">NIS</span>{{ $f->responsavel?->nis ?: '—' }}</td>
        <td><span class="rotulo">Código familiar (CadÚnico)</span>{{ $f->codigo_familiar ?: '—' }}</td>
    </tr>
    <tr>
        <td><span class="rotulo">Unidade de referência</span>{{ $p->unidade->nome }}</td>
        <td><span class="rotulo">Técnico(a) de referência</span>{{ $p->tecnico?->name ?? '—' }}</td>
        <td><span class="rotulo">Aberto em</span>{{ $p->aberto_em->format('d/m/Y') }}</td>
        <td><span class="rotulo">Situação</span>{{ $p->situacao === 'ativo' ? 'Ativo' : 'Arquivado em '.$p->arquivado_em?->format('d/m/Y') }}</td>
    </tr>
    <tr>
        <td colspan="2"><span class="rotulo">Forma de acesso</span>{{ Suas::FORMAS_INGRESSO[$p->forma_ingresso] ?? $p->forma_ingresso }}</td>
        <td><span class="rotulo">Renda per capita</span>{{ ($r = $p->rendaPerCapita()) !== null ? 'R$ '.number_format($r, 2, ',', '.') : '—' }}</td>
        <td><span class="rotulo">CadÚnico atualizado em</span>{{ $f->cadunico_atualizado_em?->format('d/m/Y') ?? '—' }}</td>
    </tr>
    <tr><td colspan="4"><span class="rotulo">Endereço</span>{{ $end?->resumo() ?? '—' }}</td></tr>
</table>

<h2>Composição familiar</h2>
<table class="dados compacta">
    <tr><th>Nome</th><th>Parentesco</th><th class="c">Idade</th><th>Escolaridade</th><th>Trabalho</th><th class="r">Renda</th><th>Benefícios</th><th>Observações</th></tr>
    @foreach ($p->membros->sortByDesc('ativo') as $mb)
        <tr @unless ($mb->ativo) class="muted" @endunless>
            <td>{{ $mb->pessoa->nomeExibicao() }}{{ $mb->ativo ? '' : ' (saiu)' }}</td>
            <td>{{ Pessoa::PARENTESCOS[$mb->pessoa->parentesco] ?? '—' }}</td>
            <td class="c">{{ $mb->pessoa->idade() ?? '—' }}</td>
            <td>{{ Suas::ESCOLARIDADES[$mb->escolaridade] ?? '—' }}</td>
            <td>{{ Suas::TRABALHO[$mb->trabalho] ?? '—' }}{{ $mb->ocupacao ? " ({$mb->ocupacao})" : '' }}</td>
            <td class="r">{{ $mb->renda !== null ? number_format((float) $mb->renda, 2, ',', '.') : '—' }}</td>
            <td>{{ collect($mb->beneficios)->map(fn ($b) => Suas::BENEFICIOS[$b] ?? $b)->join(', ') ?: '—' }}</td>
            <td>{{ collect([$mb->gestante ? 'Gestante' : null, $mb->doenca_grave ? 'Cuidados de saúde' : null, $mb->pessoa->possui_deficiencia ? 'Deficiência' : null])->filter()->join(', ') ?: '—' }}</td>
        </tr>
    @endforeach
</table>

<h2>Condições habitacionais</h2>
<table class="dados compacta">
    <tr>
        <td><span class="rotulo">Domicílio</span>{{ Suas::MORADIA['tipo'][$m['tipo'] ?? null] ?? '—' }}</td>
        <td><span class="rotulo">Paredes</span>{{ Suas::MORADIA['material'][$m['material'] ?? null] ?? '—' }}</td>
        <td><span class="rotulo">Cômodos</span>{{ $m['comodos'] ?? '—' }}</td>
        <td><span class="rotulo">Esgoto</span>{{ Suas::MORADIA['esgoto'][$m['esgoto'] ?? null] ?? '—' }}</td>
    </tr>
    <tr>
        <td><span class="rotulo">Água canalizada</span>{{ $sim($m['agua_canalizada'] ?? null) }}</td>
        <td><span class="rotulo">Energia elétrica</span>{{ $sim($m['energia'] ?? null) }}</td>
        <td><span class="rotulo">Coleta de lixo</span>{{ $sim($m['coleta_lixo'] ?? null) }}</td>
        <td><span class="rotulo">Área de risco</span>{{ $sim($m['area_risco'] ?? null) }}</td>
    </tr>
</table>

<h2>Vulnerabilidades identificadas</h2>
<p>{{ collect($p->vulnerabilidades)->map(fn ($v) => Suas::VULNERABILIDADES[$v] ?? $v)->join('; ') ?: 'Nenhuma registrada.' }}</p>
@if ($p->observacoes)<p><span class="rotulo">Observações</span>{{ $p->observacoes }}</p>@endif

@foreach ($p->acompanhamentos as $ac)
    <h2>Acompanhamento {{ strtoupper($ac->servico) }} — {{ $ac->unidade->nome }} ({{ $ac->inicio->format('d/m/Y') }}{{ $ac->desligado_em ? ' a '.$ac->desligado_em->format('d/m/Y') : ', em andamento' }})</h2>
    <p><span class="rotulo">Técnico(a) responsável</span>{{ $ac->tecnico?->name ?? '—' }}</p>
    <p><span class="rotulo">Objetivos</span>{!! nl2br(e($ac->objetivos)) !!}</p>
    @if ($ac->acoes->isNotEmpty())
        <table class="dados compacta">
            <tr><th>Ação pactuada</th><th>Responsável</th><th>Prazo</th><th>Situação</th></tr>
            @foreach ($ac->acoes as $acao)
                <tr><td>{{ $acao->descricao }}</td><td>{{ Suas::RESPONSAVEIS_ACAO[$acao->responsavel] ?? $acao->responsavel }}</td>
                    <td class="nw">{{ $acao->prazo?->format('d/m/Y') ?? '—' }}</td><td>{{ Suas::SITUACOES_ACAO[$acao->situacao] ?? $acao->situacao }}</td></tr>
            @endforeach
        </table>
    @endif
    @if ($ac->desligado_em)
        <p><span class="rotulo">Desligamento: {{ Suas::MOTIVOS_DESLIGAMENTO[$ac->motivo_desligamento] ?? $ac->motivo_desligamento }}</span>{{ $ac->parecer_desligamento }}</p>
    @endif
@endforeach

@if ($p->violacoes->isNotEmpty())
    <h2>Violações de direitos</h2>
    <table class="dados compacta">
        <tr><th>Conhecimento</th><th>Pessoa</th><th>Violações</th><th>Origem</th><th>Unidade</th><th>Situação</th></tr>
        @foreach ($p->violacoes as $v)
            <tr><td class="nw">{{ $v->data_conhecimento->format('d/m/Y') }}</td><td>{{ $v->pessoa->nomeExibicao() }}</td>
                <td>{{ collect($v->tipos)->map(fn ($t) => Suas::VIOLACOES[$t] ?? $t)->join(', ') }}</td>
                <td>{{ Suas::ORIGENS_VIOLACAO[$v->origem] ?? $v->origem }}</td><td>{{ $v->unidade->nome }}</td>
                <td>{{ $v->situacao === 'ativa' ? 'Em acompanhamento' : 'Encerrada' }}</td></tr>
        @endforeach
    </table>
@endif

@if ($p->medidas->isNotEmpty())
    <h2>Medidas socioeducativas</h2>
    <table class="dados compacta">
        <tr><th>Adolescente</th><th>Medida</th><th>Determinada em</th><th>Início</th><th>Prazo</th><th>Situação</th></tr>
        @foreach ($p->medidas as $mse)
            <tr><td>{{ $mse->pessoa->nomeExibicao() }}</td><td>{{ Suas::TIPOS_MSE[$mse->tipo] ?? $mse->tipo }}</td><td class="nw">{{ $mse->determinada_em->format('d/m/Y') }}</td>
                <td class="nw">{{ $mse->inicio?->format('d/m/Y') ?? '—' }}</td><td>{{ $mse->prazo_meses }} meses</td><td>{{ Suas::SITUACOES_MSE[$mse->situacao] ?? $mse->situacao }}</td></tr>
        @endforeach
    </table>
@endif

@if ($p->inscricoesScfv->isNotEmpty())
    <h2>Serviço de Convivência e Fortalecimento de Vínculos (SCFV)</h2>
    <table class="dados compacta">
        <tr><th>Participante</th><th>Grupo</th><th>Inscrição</th><th>Público prioritário</th><th>Situação</th></tr>
        @foreach ($p->inscricoesScfv as $insc)
            <tr><td>{{ $insc->pessoa->nomeExibicao() }}</td><td>{{ $insc->grupo->nome }} ({{ $insc->grupo->unidade?->nome }})</td>
                <td class="nw">{{ $insc->inscrito_em->format('d/m/Y') }}</td><td>{{ $insc->prioritario ? implode('; ', $insc->situacoesRotulos()) : 'Não' }}</td>
                <td>{{ $insc->situacao === 'ativa' ? 'Ativa' : 'Desligada em '.$insc->desligado_em?->format('d/m/Y') }}</td></tr>
        @endforeach
    </table>
@endif

@if ($p->beneficios->isNotEmpty())
    <h2>Benefícios eventuais</h2>
    <table class="dados compacta">
        <tr><th>Nº</th><th>Requerente</th><th>Benefício</th><th>Solicitado</th><th>Situação</th></tr>
        @foreach ($p->beneficios as $ben)
            <tr><td class="nw">{{ $ben->numero() }}</td><td>{{ $ben->pessoa->nomeExibicao() }}</td><td>{{ $ben->tipo->nome }} ({{ $ben->descricaoDoQueSeraConcedido() }})</td>
                <td class="nw">{{ $ben->solicitado_em->format('d/m/Y') }}</td>
                <td>{{ Modules\AssistenciaSocial\Support\Beneficios::SITUACOES[$ben->situacao] ?? $ben->situacao }}{{ $ben->entregue_em ? ' em '.$ben->entregue_em->format('d/m/Y') : '' }}</td></tr>
        @endforeach
    </table>
@endif

<h2>Atendimentos</h2>
@forelse ($atendimentos as $a)
    <table class="dados compacta" style="margin-bottom: 4pt">
        <tr>
            <th style="width: 18%">{{ $a->data->format('d/m/Y H:i') }}</th>
            <th>{{ Suas::TIPOS_ATENDIMENTO[$a->tipo] ?? $a->tipo }} · {{ Suas::FORMAS_ATENDIMENTO[$a->forma] ?? $a->forma }} · {{ trim(strtok(Suas::SERVICOS[$a->servico] ?? $a->servico, '—')) }}</th>
            <th style="width: 30%">{{ $a->usuario?->name ?? '—' }} ({{ $a->unidade->sigla ?: $a->unidade->nome }})</th>
        </tr>
        <tr><td colspan="3">
            <span class="rotulo">Pessoa atendida: {{ $a->pessoa->nomeExibicao() }}</span>
            @if ($a->demandas)<span class="rotulo">Demandas: {{ collect($a->demandas)->map(fn ($d) => Suas::DEMANDAS[$d] ?? $d)->join(', ') }}</span>@endif
            @if ($podeLer($a))
                {!! nl2br(e($a->descricao ?: '—')) !!}
            @else
                <span class="muted">Relato restrito à equipe da unidade de origem.</span>
            @endif
        </td></tr>
    </table>
@empty
    <p class="muted">Nenhum atendimento registrado.</p>
@endforelse

<h2>Encaminhamentos</h2>
@if ($p->encaminhamentos->isEmpty())
    <p class="muted">Nenhum encaminhamento.</p>
@else
    <table class="dados compacta">
        <tr><th>Data</th><th>Pessoa</th><th>Destino</th><th>Motivo</th><th>Situação</th></tr>
        @foreach ($p->encaminhamentos as $e)
            <tr>
                <td class="nw">{{ $e->data->format('d/m/Y') }}</td>
                <td>{{ $e->pessoa->nomeExibicao() }}</td>
                <td>{{ $e->destino }}</td>
                <td>{{ $e->motivo }}</td>
                <td>{{ Suas::SITUACOES_ENCAMINHAMENTO[$e->situacao] ?? $e->situacao }}{{ $e->retorno_em ? ' em '.$e->retorno_em->format('d/m/Y') : '' }}{{ $e->retorno ? ': '.$e->retorno : '' }}</td>
            </tr>
        @endforeach
    </table>
@endif
@endsection
