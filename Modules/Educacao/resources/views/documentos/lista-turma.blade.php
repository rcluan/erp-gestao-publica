@extends('documentos.layout')
@php use Modules\Educacao\Support\Edu; @endphp
@section('conteudo')
<table class="dados">
    <tr>
        <td><span class="rotulo">Série</span>{{ $turma->serie->nome }}</td>
        <td><span class="rotulo">Turno</span>{{ Edu::TURNOS[$turma->turno] ?? $turma->turno }}</td>
        <td><span class="rotulo">Sala</span>{{ $turma->sala ?: '—' }}</td>
        <td><span class="rotulo">Ano letivo</span>{{ $turma->anoLetivo->ano }}</td>
        <td><span class="rotulo">Alunos / vagas</span>{{ $matriculas->where('situacao', 'cursando')->count() }} / {{ $turma->vagas }}</td>
    </tr>
    @if ($turma->professores->isNotEmpty())
    <tr><td colspan="5"><span class="rotulo">Professores</span>
        {{ $turma->professores->map(fn ($p) => $p->profissional->nome().' ('.($p->funcao === 'docente' ? ($p->componente?->nome ?? 'regente') : mb_strtolower(\Modules\Educacao\Support\Censo::FUNCOES_TURMA[$p->funcao] ?? $p->funcao)).')')->implode('; ') }}
    </td></tr>
    @endif
</table>
<br>
<table class="dados">
    <thead><tr><th class="c" style="width: 1cm">Nº</th><th>Aluno(a)</th><th class="c">Nascimento</th><th>Matrícula</th><th>Responsável / observações</th></tr></thead>
    <tbody>
    @forelse ($matriculas as $i => $m)
        <tr>
            <td class="c">{{ $i + 1 }}</td>
            <td>{{ $m->aluno->nome() }}@if ($m->situacao !== 'cursando') <span class="muted">({{ $m->situacaoNome() }})</span>@endif</td>
            <td class="c">{{ $m->aluno->pessoa->data_nascimento?->format('d/m/Y') }}</td>
            <td>{{ $m->codigo }}</td>
            <td style="width: 6cm">{{ $m->aluno->necessita_atendimento_especializado ? 'AEE' : '' }}{{ $m->aluno->restricoes_alimentares ? ' · Restrição alimentar' : '' }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="muted">Turma sem alunos.</td></tr>
    @endforelse
    </tbody>
</table>
@endsection
