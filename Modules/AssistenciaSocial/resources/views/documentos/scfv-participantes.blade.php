@extends('documentos.layout')
@php use Modules\AssistenciaSocial\Support\Scfv; use Modules\AssistenciaSocial\Support\Suas; @endphp
@section('conteudo')
@php
    $prioritarios = $inscricoes->where('prioritario', true)->count();
@endphp
<p>
    <strong>{{ $grupo->nome }}</strong> — {{ $grupo->faixaRotulo() }}<br>
    <span class="muted">
        {{ $grupo->executor ?: 'Execução direta' }}{{ $grupo->horario() ? ' · '.$grupo->horario() : '' }} ·
        {{ $inscricoes->count() }} participante(s) para {{ $grupo->capacidade }} vaga(s) ·
        público prioritário: {{ $prioritarios }}{{ $inscricoes->count() ? ' ('.round(100 * $prioritarios / $inscricoes->count()).'%)' : '' }}
    </span>
</p>
<table class="dados compacta">
    <tr><th>#</th><th>Nome</th><th>Nascimento</th><th>NIS</th><th>CPF</th><th>Inscrição</th><th>Forma de acesso</th><th>Situações prioritárias</th><th>Comprovação</th></tr>
    @foreach ($inscricoes as $n => $insc)
        <tr>
            <td>{{ $n + 1 }}</td>
            <td>{{ $insc->pessoa->nomeExibicao() }}</td>
            <td class="nw">{{ $insc->pessoa->data_nascimento?->format('d/m/Y') ?? '—' }}</td>
            <td class="nw">{{ $insc->pessoa->nis ?? '—' }}</td>
            <td class="nw">{{ $insc->pessoa->cpf ?? '—' }}</td>
            <td class="nw">{{ $insc->inscrito_em->format('d/m/Y') }}</td>
            <td>{{ Suas::FORMAS_INGRESSO[$insc->forma_acesso] ?? '—' }}</td>
            <td>{{ $insc->prioritario ? implode('; ', $insc->situacoesRotulos()) : '—' }}</td>
            <td>{{ $insc->comprovacao ?? '—' }}</td>
        </tr>
    @endforeach
</table>
<p class="muted">Situações prioritárias conforme a Resolução CNAS nº 1/2013, art. 3º. Meta de atendimento do público prioritário (Res. CNAS 1/2013): {{ Scfv::META_PRIORITARIO }}% da capacidade de atendimento do município.</p>
@endsection
