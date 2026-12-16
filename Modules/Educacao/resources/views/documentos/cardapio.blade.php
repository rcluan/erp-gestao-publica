@extends('documentos.layout')
@php use Modules\Educacao\Support\Edu; @endphp
@section('conteudo')
<table class="dados">
    <tr>
        <td><span class="rotulo">Público</span>{{ $cardapio->publico ?: '—' }}</td>
        <td><span class="rotulo">Vigência</span>{{ $cardapio->inicio->format('d/m/Y') }} a {{ $cardapio->fim->format('d/m/Y') }}</td>
        <td><span class="rotulo">Nutricionista responsável técnico(a)</span>{{ $cardapio->nutricionista?->name ?? '—' }}</td>
    </tr>
</table>
<br>
<table class="dados">
    <thead><tr><th style="width: 3.2cm">Refeição</th>@foreach (Edu::DIAS_SEMANA as $dia)<th class="c">{{ $dia }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse ($refeicoes as $chave => $nome)
        <tr>
            <th>{{ $nome }}</th>
            @foreach (Edu::DIAS_SEMANA as $n => $dia)
                <td>{!! ($grade[$chave.'|'.$n] ?? collect())->map(fn ($i) => e($i->preparacao))->implode('<br>') ?: '<span class="muted">—</span>' !!}</td>
            @endforeach
        </tr>
    @empty
        <tr><td colspan="6" class="muted">Cardápio sem preparações.</td></tr>
    @endforelse
    </tbody>
</table>
@if ($cardapio->observacoes)
    <h2>Observações</h2>
    <p>{!! nl2br(e($cardapio->observacoes)) !!}</p>
@endif
<div class="assinatura">
    <div class="linha"></div>
    {{ $cardapio->nutricionista?->name ?? 'Nutricionista responsável técnico(a)' }}<br><span class="muted">Nutricionista — Responsável técnico(a) do PNAE</span>
</div>
@endsection
