@extends('documentos.layout')
@php $brl = fn ($v) => "R$\u{00A0}".number_format($v, 2, ',', '.'); $i = $indicador; @endphp
@section('conteudo')
<table class="dados">
    <tr>
        <td><span class="rotulo">{{ $i['base_tipo'] === 'repassado' ? 'Recursos repassados pelo FNDE' : 'Total comprado com recursos do PNAE' }}</span>{{ $brl($i['base']) }}</td>
        <td><span class="rotulo">Compras da agricultura familiar</span>{{ $brl($i['agricultura_familiar']) }}</td>
        <td><span class="rotulo">Percentual</span><strong class="{{ $i['atingida'] === false ? 'alerta' : '' }}">{{ $i['percentual'] !== null ? number_format($i['percentual'], 1, ',', '').'%' : '—' }}</strong></td>
        <td><span class="rotulo">Mínimo legal</span>{{ number_format($i['meta'], 0) }}%</td>
    </tr>
</table>
<p class="{{ $i['atingida'] === false ? 'alerta' : '' }}">
    @if ($i['atingida'] === null) Sem compras registradas com recursos do PNAE no exercício.
    @elseif ($i['atingida']) Meta mínima atingida.
    @else Abaixo do mínimo: faltam {{ $brl(max(0, $i['base'] * $i['meta'] / 100 - $i['agricultura_familiar'])) }} em aquisições da agricultura familiar.
    @endif
</p>
<h2>Compras com recursos do PNAE por fornecedor</h2>
<table class="dados compacta">
    <thead><tr><th>Fornecedor</th><th>CPF/CNPJ</th><th>Agric. familiar</th><th>CAF</th><th class="c">Entregas</th><th class="r">Valor</th></tr></thead>
    <tbody>
    @forelse ($compras as $c)
        <tr>
            <td>{{ $c['fornecedor']?->nome ?? 'Sem fornecedor informado' }}</td>
            <td class="nw">{{ $c['fornecedor']?->documento ?? '—' }}</td>
            <td>{{ $c['fornecedor']?->agricultura_familiar ? 'Sim' : 'Não' }}</td>
            <td>{{ $c['fornecedor']?->caf ?? '—' }}</td>
            <td class="c">{{ $c['entregas'] }}</td>
            <td class="r">{{ $brl($c['valor']) }}</td>
        </tr>
    @empty
        <tr><td colspan="6" class="muted">Nenhuma compra.</td></tr>
    @endforelse
    </tbody>
</table>
<p class="muted" style="font-size: 7.5pt">Lei 11.947/2009, art. 14, com redação da Lei 15.226/2025: no mínimo {{ number_format($i['meta'], 0) }}% dos recursos repassados pelo FNDE no âmbito do PNAE devem ser usados na compra de gêneros diretamente da agricultura familiar e do empreendedor familiar rural. O percentual é configurável no ano letivo. Informe o valor repassado pelo FNDE para que a base de cálculo siga a lei; sem ele, o sistema usa o total comprado.</p>
@endsection
