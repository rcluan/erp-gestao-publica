@extends('documentos.layout')
@php
    use Modules\Educacao\Support\Edu;
    $fmt = fn ($n) => rtrim(rtrim(number_format($n, 3, ',', '.'), '0'), ',');
@endphp
@section('conteudo')
<table class="dados compacta">
    <thead><tr><th>Gênero</th><th>Categoria</th><th class="r">Saldo</th><th>Unid.</th><th class="c">Próxima validade</th></tr></thead>
    <tbody>
    @forelse ($saldos as $s)
        <tr>
            <td>{{ $s['genero']->nome }}</td>
            <td>{{ Edu::CATEGORIAS_GENERO[$s['genero']->categoria] ?? '—' }}</td>
            <td class="r {{ $s['saldo'] <= 0 ? 'muted' : '' }}">{{ $fmt($s['saldo']) }}</td>
            <td>{{ $s['genero']->unidade }}</td>
            <td class="c {{ $s['validade'] && $s['validade']->diffInDays(now(), true) <= 15 ? 'alerta' : '' }}">{{ $s['validade']?->format('d/m/Y') ?? '—' }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="muted">Nenhum movimento neste local.</td></tr>
    @endforelse
    </tbody>
</table>
<p class="muted" style="font-size: 7.5pt">Validade em destaque: vence em até 15 dias (considera os lotes recebidos ainda não vencidos).</p>
<div class="assinatura"><div class="linha"></div>Responsável pela conferência</div>
@endsection
