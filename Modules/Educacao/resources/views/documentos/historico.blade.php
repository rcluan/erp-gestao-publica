@extends('documentos.layout')
@php
    use Modules\Educacao\Support\Edu;
    $p = $aluno->pessoa;
    $fmt = fn ($n) => $n === null ? '—' : number_format($n, 1, ',', '');
@endphp
@section('conteudo')
<table class="dados">
    <tr>
        <td colspan="2"><span class="rotulo">Aluno(a)</span>{{ $aluno->nome() }}</td>
        <td><span class="rotulo">Nascimento</span>{{ $p->data_nascimento?->format('d/m/Y') ?? '—' }}</td>
        <td><span class="rotulo">Código INEP</span>{{ $aluno->codigo_inep ?: '—' }}</td>
    </tr>
    <tr>
        <td colspan="2"><span class="rotulo">Filiação</span>{{ collect([$p->nome_mae, $p->nome_pai])->filter()->implode(' e ') ?: '—' }}</td>
        <td colspan="2"><span class="rotulo">CPF</span>{{ $p->cpf ?: '—' }}</td>
    </tr>
</table>

<h2>Rendimento por ano letivo (médias finais)</h2>
@if ($anos->isEmpty())
    <p class="muted">Sem matrículas com resultado na rede.</p>
@else
<table class="dados compacta">
    <thead>
        <tr><th>Componente curricular</th>
            @foreach ($anos as $a)<th class="c">{{ $a['m']->anoLetivo->ano }}<br>{{ $a['m']->serie->nome }}</th>@endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($componentes as $c)
            <tr><td>{{ $c }}</td>
                @foreach ($anos as $a)
                    <td class="c">{{ $a['m']->serie->avaliacao_conceitual ? '' : $fmt($a['medias'][$c] ?? null) }}</td>
                @endforeach
            </tr>
        @endforeach
        <tr><th>Avaliação descritiva</th>
            @foreach ($anos as $a)<td class="c">{{ $a['m']->serie->avaliacao_conceitual ? 'Sim' : '' }}</td>@endforeach
        </tr>
        <tr><th>Frequência</th>
            @foreach ($anos as $a)<td class="c">{{ $a['frequencia'] !== null ? number_format($a['frequencia'], 1, ',', '').'%' : '—' }}</td>@endforeach
        </tr>
        <tr><th>Escola</th>
            @foreach ($anos as $a)<td class="c">{{ $a['m']->escola->nome }}</td>@endforeach
        </tr>
        <tr><th>Resultado</th>
            @foreach ($anos as $a)<td class="c"><strong>{{ $a['m']->situacaoNome() }}</strong></td>@endforeach
        </tr>
    </tbody>
</table>
@endif
<p class="muted" style="font-size: 7.5pt">Este histórico registra os anos cursados na rede municipal com o sistema. Anos cursados em outras redes devem ser transcritos dos documentos de origem.</p>
<div class="assinatura" style="margin-top: 36pt"><div class="linha"></div>Secretaria escolar</div>
@endsection
