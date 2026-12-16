@extends('documentos.layout')
@section('conteudo')
@php $abaixo = $linhas->where('situacao', 'Abaixo do mínimo')->count(); @endphp
<p>
    {{ $linhas->count() }} estudante(s) beneficiário(s) com matrícula ativa.
    <strong class="{{ $abaixo ? 'alerta' : '' }}">{{ $abaixo }} abaixo da frequência mínima.</strong>
    {{ $linhas->where('situacao', 'Sem registro')->count() }} sem registro de frequência no mês.
</p>
<table class="dados compacta">
    <thead><tr>
        <th>Aluno(a)</th><th>NIS</th><th class="c">Idade</th><th>Escola</th><th>Turma</th>
        <th class="c">Aulas</th><th class="c">Faltas</th><th class="c">Freq.</th><th class="c">Mínimo</th><th>Situação</th>
    </tr></thead>
    <tbody>
    @forelse ($linhas as $l)
        <tr>
            <td>{{ $l['m']->aluno->nome() }}</td>
            <td>{{ $l['m']->aluno->pessoa->nis ?: '—' }}</td>
            <td class="c">{{ $l['idade'] ?? '—' }}</td>
            <td>{{ $l['m']->escola->nome }}</td>
            <td>{{ $l['m']->turma?->nome ?? 'Sem turma' }}</td>
            <td class="c">{{ $l['f']['total'] ?? 0 }}</td>
            <td class="c">{{ $l['f']['faltas'] ?? 0 }}</td>
            <td class="c">{{ isset($l['f']['percentual']) ? number_format($l['f']['percentual'], 0).'%' : '—' }}</td>
            <td class="c">{{ $l['minima'] ? number_format($l['minima'], 0).'%' : '—' }}</td>
            <td class="{{ $l['situacao'] === 'Abaixo do mínimo' ? 'alerta' : '' }}">{{ $l['situacao'] }}</td>
        </tr>
    @empty
        <tr><td colspan="10" class="muted">Nenhum beneficiário encontrado.</td></tr>
    @endforelse
    </tbody>
</table>
<p class="muted" style="font-size: 7.5pt">Condicionalidade de educação do Programa Bolsa Família (Lei 14.601/2023, art. 10): frequência mínima de 60% para crianças de 4 a 5 anos e de 75% para estudantes de 6 a 17 anos. Faltas justificadas são abonadas. Use este relatório para conferência antes do registro no Sistema Presença (MEC).</p>
@endsection
