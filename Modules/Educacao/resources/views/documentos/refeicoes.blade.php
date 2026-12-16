@extends('documentos.layout')
@section('conteudo')
<table class="dados compacta">
    <thead><tr>
        <th>Escola</th><th class="c">Alunos</th><th class="c">Dias com registro</th>
        @foreach ($refeicoes as $nome)<th class="c">{{ $nome }}</th>@endforeach
        <th class="c">Total</th><th class="c">Média/dia</th>
    </tr></thead>
    <tbody>
    @foreach ($linhas as $l)
        <tr>
            <td>{{ $l['escola']->nome }}</td>
            <td class="c">{{ $l['alunos'] }}</td>
            <td class="c">{{ $l['dias'] }}</td>
            @foreach ($refeicoes as $chave => $nome)<td class="c">{{ number_format($l['porRefeicao'][$chave] ?? 0, 0, ',', '.') }}</td>@endforeach
            <td class="c"><strong>{{ number_format($l['total'], 0, ',', '.') }}</strong></td>
            <td class="c">{{ $l['dias'] ? number_format($l['total'] / $l['dias'], 0, ',', '.') : '—' }}</td>
        </tr>
    @endforeach
    <tr>
        <th>Total</th><th class="c">{{ $linhas->sum('alunos') }}</th><th></th>
        @foreach ($refeicoes as $chave => $nome)<th class="c">{{ number_format($linhas->sum(fn ($l) => $l['porRefeicao'][$chave] ?? 0), 0, ',', '.') }}</th>@endforeach
        <th class="c">{{ number_format($linhas->sum('total'), 0, ',', '.') }}</th><th></th>
    </tr>
    </tbody>
</table>
<p class="muted" style="font-size: 7.5pt">Alunos: matrículas ativas no ano letivo corrente. Escolas sem registro no mês aparecem zeradas.</p>
@endsection
