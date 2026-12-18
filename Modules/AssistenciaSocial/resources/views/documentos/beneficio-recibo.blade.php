@extends('documentos.layout')
@php
    use Modules\AssistenciaSocial\Support\Beneficios;
    $p = $b->pessoa;
    $end = $p->endereco ?? $p->familia?->endereco;
    $local = $end?->municipio;
@endphp
@section('conteudo')
<p style="margin-top: 10pt"><strong>Recibo de benefício eventual nº {{ $b->numero() }}</strong></p>

<table class="dados compacta">
    <tr><th style="width: 24%">Benefício</th><td>{{ $b->tipo->nome }} — {{ $b->tipo->modalidadeRotulo() }}</td></tr>
    <tr><th>Concedido</th><td>{{ $b->descricaoDoQueSeraConcedido() }}</td></tr>
    <tr><th>Requerente</th><td>{{ $p->nomeExibicao() }}{{ $p->cpf ? ' — CPF '.$p->cpf : '' }}{{ $p->nis ? ' — NIS '.$p->nis : '' }}</td></tr>
    @if ($end)<tr><th>Endereço</th><td>{{ $end->resumo() }}</td></tr>@endif
    <tr><th>Solicitado em</th><td>{{ $b->solicitado_em->format('d/m/Y') }}</td></tr>
    <tr><th>Deferido em</th><td>{{ $b->decidido_em?->format('d/m/Y') }}{{ $b->decisor ? ' por '.$b->decisor->name : '' }}</td></tr>
    <tr><th>Entregue em</th><td>{{ $b->entregue_em->format('d/m/Y') }}{{ $b->entregador ? ' por '.$b->entregador->name : '' }}</td></tr>
    @if ($b->tipo->base_legal)<tr><th>Base legal</th><td>{{ $b->tipo->base_legal }}</td></tr>@endif
</table>

<p class="texto" style="margin-top: 14pt">Recebi, de {{ $b->unidade->nome }}, o benefício eventual acima descrito, concedido nos termos da Lei Orgânica da Assistência Social (Lei nº 8.742/1993, art. 22) e da legislação municipal, em caráter provisório e não contributivo.</p>
@if ($b->observacao_entrega)<p class="texto"><span class="muted">Observações:</span> {{ $b->observacao_entrega }}</p>@endif

<p class="texto" style="text-align: right; margin-top: 18pt">{{ $local ? $local.', ' : '' }}{{ $b->entregue_em->translatedFormat('d \d\e F \d\e Y') }}.</p>

<div class="assinatura" style="margin-top: 30pt">
    <div class="linha"></div>
    {{ $b->recebedor_nome }}{{ $b->recebedor_documento ? ' — '.$b->recebedor_documento : '' }}<br>
    <span class="muted">Recebedor(a)</span>
</div>
<div class="assinatura" style="margin-top: 24pt">
    <div class="linha"></div>
    {{ $b->entregador?->name ?? 'Responsável pela entrega' }}<br>
    <span class="muted">{{ $b->unidade->nome }}</span>
</div>
@endsection
