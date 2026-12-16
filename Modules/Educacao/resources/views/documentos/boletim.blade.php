@extends('documentos.layout')
@php
    use Modules\Educacao\Support\Edu;
    $fmt = fn ($n) => $n === null ? '—' : number_format($n, 1, ',', '');
    $situacoes = ['em_curso' => 'Em curso', 'aprovado' => 'Aprovado', 'reprovado' => 'Reprovado'];
@endphp
@section('conteudo')
<table class="dados">
    <tr>
        <td colspan="2"><span class="rotulo">Aluno(a)</span>{{ $m->aluno->nome() }}</td>
        <td><span class="rotulo">Matrícula</span>{{ $m->codigo }}</td>
        <td><span class="rotulo">Ano letivo</span>{{ $m->anoLetivo->ano }}</td>
    </tr>
    <tr>
        <td><span class="rotulo">Série</span>{{ $m->serie->nome }}</td>
        <td><span class="rotulo">Turma</span>{{ $m->turma?->nome ?? '—' }}</td>
        <td><span class="rotulo">Turno</span>{{ $m->turma ? (Edu::TURNOS[$m->turma->turno] ?? '') : '—' }}</td>
        <td><span class="rotulo">Situação</span>{{ $m->situacaoNome() }}</td>
    </tr>
</table>

@if ($m->serie->avaliacao_conceitual)
    <h2>Pareceres descritivos</h2>
    @forelse ($boletim->first()['pareceres'] as $numero => $parecer)
        <p><strong>{{ $periodos->firstWhere('numero', $numero)?->nome }}:</strong> {{ $parecer }}</p>
    @empty
        <p class="muted">Nenhum parecer lançado.</p>
    @endforelse
@else
    <h2>Rendimento</h2>
    <table class="dados">
        <thead><tr>
            <th>Componente curricular</th>
            @foreach ($periodos as $p)<th class="c">{{ $p->numero }}º</th>@endforeach
            <th class="c">Média</th><th class="c">Faltas</th><th class="c">Freq.</th><th>Situação</th>
        </tr></thead>
        <tbody>
        @foreach ($boletim as $l)
            <tr>
                <td>{{ $l['componente'] }}</td>
                @foreach ($periodos as $p)<td class="c">{{ $fmt($l['notas'][$p->numero] ?? null) }}</td>@endforeach
                <td class="c {{ $l['abaixo_da_media'] ? 'alerta' : '' }}">{{ $fmt($l['media']) }}</td>
                <td class="c">{{ $l['faltas'] }}</td>
                <td class="c">{{ $l['frequencia'] !== null ? number_format($l['frequencia'], 0).'%' : '—' }}</td>
                <td>{{ $situacoes[$l['situacao']] ?? '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="muted" style="font-size: 8pt">Média para aprovação: {{ $fmt((float) $m->anoLetivo->media_aprovacao) }}. Frequência mínima: {{ number_format((float) $m->anoLetivo->frequencia_minima, 0) }}% (LDB, art. 24, VI).</p>
@endif

<h2>Frequência geral</h2>
<p>
    {{ $frequencia['total'] }} aula(s) registrada(s), {{ $frequencia['faltas'] }} falta(s) —
    <strong class="{{ $infrequente ? 'alerta' : '' }}">{{ $frequencia['percentual'] !== null ? number_format($frequencia['percentual'], 1, ',', '').'%' : 'sem registros' }}</strong>
    @if ($infrequente) (abaixo da frequência mínima) @endif
</p>
@endsection
