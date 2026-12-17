@extends('documentos.layout')
@php use Modules\Educacao\Support\Edu; @endphp
@section('conteudo')
<table class="dados">
    <tr>
        <td><span class="rotulo">Rotas ativas</span>{{ $rotas->count() }}</td>
        <td><span class="rotulo">Alunos transportados</span>{{ $transportados }}</td>
        <td><span class="rotulo">Residentes em zona rural</span>{{ $residenciaRural }}</td>
        <td><span class="rotulo">Km/dia (todas as rotas)</span>{{ number_format($rotas->sum('km_diario'), 1, ',', '.') }}</td>
        <td><span class="rotulo">Sem rota</span>{{ $semRota->count() }}</td>
    </tr>
</table>

<h2>Rotas</h2>
<table class="dados compacta">
    <thead><tr><th>Código</th><th>Rota</th><th>Turno</th><th>Zona</th><th>Escolas</th><th>Veículo</th><th>Condutor</th><th class="c">Alunos</th><th class="c">Lugares</th><th class="c">Km/dia</th></tr></thead>
    <tbody>
    @forelse ($rotas as $r)
        <tr>
            <td>{{ $r->codigo }}</td><td>{{ $r->nome }}</td><td>{{ Edu::TURNOS[$r->turno] ?? $r->turno }}</td><td>{{ Edu::ZONAS[$r->escolar?->zona] ?? $r->escolar?->zona }}</td>
            <td>{{ $r->escolas->pluck('nome')->implode('; ') }}</td>
            <td>{{ $r->veiculo?->placa ?? '—' }}</td><td>{{ $r->motorista?->nome ?? '—' }}</td>
            <td class="c {{ $r->veiculo && $r->alunos_ativos_count > $r->capacidade() ? 'alerta' : '' }}">{{ $r->alunos_ativos_count }}</td>
            <td class="c">{{ $r->veiculo?->capacidade ?? '—' }}</td><td class="c">{{ $r->km_diario ?? '—' }}</td>
        </tr>
    @empty
        <tr><td colspan="10" class="muted">Nenhuma rota cadastrada.</td></tr>
    @endforelse
    </tbody>
</table>

@if ($pendencias->isNotEmpty())
    <h2>Pendências</h2>
    <ul>
        @foreach ($pendencias as $p)<li class="{{ $p['nivel'] === 'danger' ? 'alerta' : '' }}">{{ $p['mensagem'] }}</li>@endforeach
    </ul>
@endif

@if ($semRota->isNotEmpty())
    <h2>Alunos que declaram usar transporte e estão sem rota</h2>
    <table class="dados compacta">
        <thead><tr><th>Aluno(a)</th><th>Matrícula</th><th>Escola</th><th>Turma</th></tr></thead>
        <tbody>
        @foreach ($semRota as $m)
            <tr><td>{{ $m->aluno->nome() }}</td><td>{{ $m->codigo }}</td><td>{{ $m->escola->nome }}</td><td>{{ $m->turma?->nome ?? '—' }}</td></tr>
        @endforeach
        </tbody>
    </table>
@endif
<p class="muted" style="font-size: 7.5pt">A zona de residência vem do endereço da pessoa ou da família no cadastro único. O PNATE considera os alunos da educação básica pública residentes em área rural que utilizam transporte escolar (dados do Censo Escolar).</p>
@endsection
