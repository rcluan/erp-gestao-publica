@extends('documentos.layout')
@section('conteudo')
@if ($dias->isEmpty())
    <p class="muted">Nenhuma aula registrada no período.</p>
@else
<table class="dados compacta">
    <thead>
        <tr>
            <th class="c">Nº</th><th>Aluno(a)</th>
            @foreach ($dias as $d)<th class="c">{{ substr($d, 8, 2) }}</th>@endforeach
            <th class="c">Aulas</th><th class="c">Faltas</th><th class="c">Just.</th><th class="c">Freq.</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($matriculas as $i => $m)
        @php $t = $totais->get($m->id); @endphp
        <tr>
            <td class="c">{{ $i + 1 }}</td>
            <td>{{ $m->aluno->nome() }}</td>
            @foreach ($dias as $d)
                @php $c = $grade[$m->id][$d] ?? null; @endphp
                <td class="c">
                    @if ($c === null) <span class="muted">·</span>
                    @elseif ($c['faltas'] > 0) <strong>{{ $c['faltas'] > 1 ? $c['faltas'].'F' : 'F' }}</strong>
                    @elseif ($c['justificadas'] > 0) J
                    @else • @endif
                </td>
            @endforeach
            <td class="c">{{ $t['total'] ?? 0 }}</td>
            <td class="c">{{ $t['faltas'] ?? 0 }}</td>
            <td class="c">{{ $t['justificadas'] ?? 0 }}</td>
            <td class="c {{ $t && $t['percentual'] !== null && $t['percentual'] < $minima ? 'alerta' : '' }}">{{ $t && $t['percentual'] !== null ? number_format($t['percentual'], 0).'%' : '—' }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
<p class="muted" style="font-size: 7.5pt">Legenda: • presente · F falta (2F = duas aulas) · J falta justificada (abonada) · “·” sem registro (fora da turma na data). {{ $aulasNoMes }} aula(s) no mês. Frequência mínima: {{ number_format($minima, 0) }}%.</p>
@endif
@endsection
