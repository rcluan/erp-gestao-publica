@extends('documentos.layout')
@php
    use Modules\AssistenciaSocial\Support\Suas;
    $p = $e->pessoa;
    $end = $p->endereco ?? $p->familia?->endereco;
    $local = $end?->municipio;
@endphp
@section('conteudo')
<p style="margin-top: 10pt"><strong>Encaminhamento nº {{ $e->id }}/{{ $e->data->format('Y') }}</strong></p>
<p>Ao(À): <strong>{{ $e->unidadeDestino?->nome ?? $e->destino }}</strong>{{ $e->unidadeDestino && $e->destino !== $e->unidadeDestino->nome ? ' — '.$e->destino : '' }}<br>
<span class="muted">Área: {{ Suas::AREAS_ENCAMINHAMENTO[$e->area] ?? $e->area }}</span></p>

<p class="texto" style="margin-top: 16pt">Encaminhamos o(a) Sr(a). <strong>{{ $p->nomeExibicao() }}</strong>{{ $p->data_nascimento ? ', nascido(a) em '.$p->data_nascimento->format('d/m/Y') : '' }}{{ $p->cpf ? ', CPF '.$p->cpf : '' }}{{ $p->nis ? ', NIS '.$p->nis : '' }}{{ $end ? ', residente em '.$end->resumo() : '' }}, acompanhado(a) por esta unidade, para atendimento conforme descrito abaixo.</p>

<h2>Motivo do encaminhamento</h2>
<p class="texto">{!! nl2br(e($e->motivo)) !!}</p>

<p class="texto">Solicitamos, por gentileza, o retorno (contrarreferência) sobre o atendimento prestado{{ $e->prazo_retorno ? ' até '.$e->prazo_retorno->format('d/m/Y') : '' }}, pelo telefone ou e-mail da unidade, ou devolvendo a parte destacável abaixo.</p>

<p class="texto" style="text-align: right; margin-top: 18pt">{{ $local ? $local.', ' : '' }}{{ $e->data->translatedFormat('d \d\e F \d\e Y') }}.</p>
<div class="assinatura">
    <div class="linha"></div>
    {{ $e->usuario?->name ?? 'Técnico(a) responsável' }}{{ $e->usuario?->cargo ? ' — '.$e->usuario->cargo : '' }}<br>
    <span class="muted">{{ $e->unidade->nome }}</span>
</div>

<div style="margin-top: 30pt; border-top: 1px dashed #666; padding-top: 8pt">
    <p><strong>Contrarreferência — encaminhamento nº {{ $e->id }}/{{ $e->data->format('Y') }}</strong> ({{ $p->nomeExibicao() }})</p>
    <p>( ) Atendido(a) em ____/____/________ &nbsp;&nbsp; ( ) Não atendido(a) — motivo: ______________________________________</p>
    <p>Observações: ________________________________________________________________________________</p>
    <p>Responsável: ___________________________________________ &nbsp; Serviço: _____________________________</p>
</div>
@endsection
