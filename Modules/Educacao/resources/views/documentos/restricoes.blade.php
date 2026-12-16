@extends('documentos.layout')
@section('conteudo')
<table class="dados compacta">
    <thead><tr><th>Escola</th><th>Turma</th><th>Aluno(a)</th><th class="c">Nascimento</th><th>Restrição / necessidade alimentar</th></tr></thead>
    <tbody>
    @forelse ($matriculas as $m)
        <tr>
            <td>{{ $m->escola->nome }}</td>
            <td>{{ $m->turma?->nome ?? '—' }}</td>
            <td>{{ $m->aluno->nome() }}</td>
            <td class="c">{{ $m->aluno->pessoa->data_nascimento?->format('d/m/Y') }}</td>
            <td>{{ $m->aluno->restricoes_alimentares }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="muted">Nenhum aluno com restrição alimentar informada.</td></tr>
    @endforelse
    </tbody>
</table>
<p class="muted" style="font-size: 7.5pt">Dado de saúde (dado pessoal sensível, LGPD art. 11): use apenas para o planejamento de cardápios especiais e não divulgue.</p>
@endsection
