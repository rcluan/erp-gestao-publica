@extends('documentos.layout')
@php use Modules\Educacao\Support\Edu; $tm = 0; $tv = 0; @endphp
@section('conteudo')
@forelse ($escolas as $escola)
    @php $m = $escola->turmas->sum('matriculas_ativas_count'); $v = $escola->turmas->sum('vagas'); $tm += $m; $tv += $v; @endphp
    <h2>{{ $escola->nome }} <span class="muted">({{ Edu::ZONAS[$escola->zona] ?? $escola->zona }})</span></h2>
    <table class="dados compacta">
        <thead><tr><th>Turma</th><th>Série</th><th>Turno</th><th class="c">Matrículas</th><th class="c">Vagas</th><th class="c">Ocupação</th></tr></thead>
        <tbody>
        @forelse ($escola->turmas->sortBy('nome') as $t)
            <tr>
                <td>{{ $t->nome }}</td><td>{{ $t->serie->nome }}</td><td>{{ Edu::TURNOS[$t->turno] ?? $t->turno }}</td>
                <td class="c">{{ $t->matriculas_ativas_count }}</td><td class="c">{{ $t->vagas }}</td>
                <td class="c">{{ $t->vagas ? round($t->matriculas_ativas_count * 100 / $t->vagas).'%' : '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">Sem turmas no ano letivo.</td></tr>
        @endforelse
        <tr>
            <th colspan="3">Total da escola{{ ($semTurma[$escola->id] ?? 0) ? ' — '.$semTurma[$escola->id].' aluno(s) aguardando turma' : '' }}</th>
            <th class="c">{{ $m }}</th><th class="c">{{ $v }}</th><th class="c">{{ $v ? round($m * 100 / $v).'%' : '—' }}</th>
        </tr>
        </tbody>
    </table>
@empty
    <p class="muted">Nenhuma escola.</p>
@endforelse
@if ($escolas->count() > 1)
    <h2>Total geral: {{ $tm }} matrícula(s) enturmada(s) em {{ $tv }} vaga(s) ({{ $tv ? round($tm * 100 / $tv) : 0 }}% de ocupação)</h2>
@endif
@endsection
