@extends('documentos.layout')
@php use Modules\Educacao\Support\Edu; @endphp
@section('conteudo')
<table class="dados">
    <tr>
        <td><span class="rotulo">Veículo</span>{{ $rota->veiculo ? $rota->veiculo->placa.' — '.$rota->veiculo->descricao : 'Não definido' }}</td>
        <td><span class="rotulo">Lugares</span>{{ $rota->veiculo?->capacidade ?? '—' }}</td>
        <td><span class="rotulo">Condutor</span>{{ $rota->motorista?->nome ?? 'Não definido' }}{{ $rota->motorista?->telefone ? ' · '.$rota->motorista->telefone : '' }}</td>
        <td><span class="rotulo">Saída prevista</span>{{ $rota->saida_prevista ?: '—' }}</td>
    </tr>
    <tr>
        <td colspan="3"><span class="rotulo">Escolas atendidas</span>{{ $rota->escolas->pluck('nome')->implode('; ') }}</td>
        <td><span class="rotulo">Km/dia</span>{{ $rota->km_diario ?? '—' }}</td>
    </tr>
    @if ($rota->itinerario)
        <tr><td colspan="4"><span class="rotulo">Itinerário</span>{!! nl2br(e($rota->itinerario)) !!}</td></tr>
    @endif
</table>
<br>
<table class="dados compacta">
    <thead><tr><th class="c">Nº</th><th>Aluno(a)</th><th>Escola / turma</th><th>Ponto de embarque</th><th>Responsável / telefone</th><th class="c" style="width: 1.4cm">Ida</th><th class="c" style="width: 1.4cm">Volta</th></tr></thead>
    <tbody>
    @forelse ($alunos as $i => $a)
        @php $m = $a->matricula; $resp = $m->aluno->responsavel; @endphp
        <tr>
            <td class="c">{{ $i + 1 }}</td>
            <td>{{ $m->aluno->nome() }}</td>
            <td>{{ $m->escola->nome }}{{ $m->turma ? ' — '.$m->turma->nome : '' }}</td>
            <td>{{ $a->ponto_embarque ?: '—' }}</td>
            <td>{{ $resp?->nome ?? '—' }}{{ $resp?->telefone ? ' · '.$resp->telefone : '' }}</td>
            <td></td><td></td>
        </tr>
    @empty
        <tr><td colspan="7" class="muted">Nenhum aluno vinculado.</td></tr>
    @endforelse
    </tbody>
</table>
<p class="muted" style="font-size: 7.5pt">{{ $alunos->count() }} aluno(s){{ $rota->veiculo ? ' para '.$rota->veiculo->capacidade.' lugares' : '' }}. Colunas Ida/Volta para conferência do condutor.</p>
@endsection
