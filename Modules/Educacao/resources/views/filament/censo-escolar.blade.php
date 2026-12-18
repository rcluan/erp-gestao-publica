@php
    $resumo = collect($coleta)->map(fn ($e) => [
        'escola' => $e['escola']['nome'], 'inep' => $e['escola']['codigo_inep'],
        'turmas' => count($e['turmas']), 'matriculas' => count($e['matriculas']),
        'profissionais' => collect($e['pessoas'])->where('profissional', true)->count(),
    ]);
    $mostrar = $pendencias->take(500);
@endphp
{{-- Estilos inline: o CSS compilado do Filament não inclui utilitários Tailwind arbitrários das views do módulo --}}
@php
    $rotulo = 'font-size: .8rem; color: rgb(107 114 128);';
    $valor = 'font-size: 1.1rem; font-weight: 600;';
    $tabela = 'width: 100%; font-size: .875rem; border-collapse: collapse;';
    $th = 'text-align: left; color: rgb(107 114 128); font-weight: 500; padding: .35rem .5rem;';
    $td = 'padding: .4rem .5rem; border-top: 1px solid rgba(127,127,127,.15); vertical-align: top;';
    $num = 'text-align: right;';
@endphp
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <x-filament::section>
        <x-slot name="heading">Situação</x-slot>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); gap: 1rem;">
            <div><div style="{{ $rotulo }}">Data de referência</div><div style="{{ $valor }}">{{ $referencia?->format('d/m/Y') ?? '—' }}</div></div>
            <div><div style="{{ $rotulo }}">Matrículas na referência</div><div style="{{ $valor }}">{{ $resumo->sum('matriculas') }}</div></div>
            <div><div style="{{ $rotulo }}">Erros / alertas</div>
                <div style="{{ $valor }}"><span style="color: rgb(220 38 38)">{{ $erros }}</span> / <span style="color: rgb(217 119 6)">{{ $pendencias->count() - $erros }}</span></div></div>
            <div><div style="{{ $rotulo }}">Leiaute do INEP</div>
                <div style="{{ $valor }}">{{ $leiaute ? 'Configurado ('.$leiaute->ano().')' : 'Não configurado' }}</div></div>
        </div>
        <p style="margin-top: .75rem; {{ $rotulo }}">São declaradas as matrículas ativas na data de referência. Esta conferência antecipa os erros mais comuns, mas não substitui a crítica do Educacenso depois da importação.</p>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Escolas</x-slot>
        <table style="{{ $tabela }}">
            <thead><tr><th style="{{ $th }}">Escola</th><th style="{{ $th }}">INEP</th><th style="{{ $th }} {{ $num }}">Turmas</th><th style="{{ $th }} {{ $num }}">Matrículas</th><th style="{{ $th }} {{ $num }}">Profissionais</th></tr></thead>
            <tbody>
            @foreach ($resumo as $r)
                <tr><td style="{{ $td }}">{{ $r['escola'] }}</td><td style="{{ $td }}">{{ $r['inep'] ?? '—' }}</td>
                    <td style="{{ $td }} {{ $num }}">{{ $r['turmas'] }}</td><td style="{{ $td }} {{ $num }}">{{ $r['matriculas'] }}</td><td style="{{ $td }} {{ $num }}">{{ $r['profissionais'] }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Pendências ({{ $pendencias->count() }})</x-slot>
        @if ($pendencias->isEmpty())
            <p style="font-size: .875rem; color: rgb(22 163 74)">Nenhuma pendência encontrada.</p>
        @else
            <table style="{{ $tabela }}">
                <thead><tr><th style="{{ $th }}">Nível</th><th style="{{ $th }}">Onde</th><th style="{{ $th }}">Item</th><th style="{{ $th }}">Pendência</th></tr></thead>
                <tbody>
                @foreach ($mostrar as $p)
                    <tr>
                        <td style="{{ $td }}"><x-filament::badge :color="$p['nivel'] === 'erro' ? 'danger' : 'warning'">{{ $p['nivel'] === 'erro' ? 'Erro' : 'Alerta' }}</x-filament::badge></td>
                        <td style="{{ $td }}">{{ $p['grupo'] }}</td>
                        <td style="{{ $td }}">@if ($p['url'])<a href="{{ $p['url'] }}" target="_blank" style="color: var(--primary-600); text-decoration: underline">{{ $p['item'] }}</a>@else{{ $p['item'] }}@endif</td>
                        <td style="{{ $td }}">{{ $p['mensagem'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @if ($pendencias->count() > $mostrar->count())
                <p style="margin-top: .5rem; {{ $rotulo }}">Mostrando as primeiras {{ $mostrar->count() }}. Corrija e recarregue para ver as demais.</p>
            @endif
        @endif
    </x-filament::section>
</div>
