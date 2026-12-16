@extends('documentos.layout')
@php
    use Modules\Educacao\Support\Edu;
    $p = $m->aluno->pessoa;
    $cursando = $m->situacao === 'cursando';
    $local = $m->escola->endereco?->municipio;
    $e = fn ($v) => e($v);
    $frase = 'Declaramos, para os devidos fins, que <strong>'.$e($m->aluno->nome()).'</strong>'
        .($p->data_nascimento ? ', nascido(a) em '.$p->data_nascimento->format('d/m/Y') : '')
        .($p->nome_mae ? ', filho(a) de '.$e($p->nome_mae).($p->nome_pai ? ' e de '.$e($p->nome_pai) : '') : '')
        .', '.($cursando ? 'está regularmente matriculado(a)' : 'esteve matriculado(a)')
        .' nesta unidade escolar no ano letivo de <strong>'.$m->anoLetivo->ano.'</strong>, no(a) <strong>'.$e($m->serie->nome).'</strong>'
        .($m->turma ? ', turma '.$e($m->turma->nome).', turno '.mb_strtolower(Edu::TURNOS[$m->turma->turno] ?? $m->turma->turno) : '')
        .', sob a matrícula nº <strong>'.$m->codigo.'</strong>'
        .(! $cursando ? ', com situação final <strong>'.mb_strtolower($m->situacaoNome()).'</strong>'.($m->data_saida ? ' em '.$m->data_saida->format('d/m/Y') : '') : '')
        .'.';
@endphp
@section('conteudo')
<p class="texto" style="margin-top: 30pt">{!! $frase !!}</p>
<p class="texto">Data da matrícula: {{ $m->data_matricula->format('d/m/Y') }}.</p>
<p class="texto">Por ser expressão da verdade, firmamos a presente declaração.</p>
<p class="texto" style="text-align: right; margin-top: 24pt">{{ $local ? $local.', ' : '' }}{{ now()->translatedFormat('d \d\e F \d\e Y') }}.</p>
<div class="assinatura">
    <div class="linha"></div>
    {{ $m->escola->diretor?->name ?? 'Direção / Secretaria escolar' }}<br>
    <span class="muted">{{ $m->escola->nome }}</span>
</div>
@endsection
