@php
    $resumo = collect($coleta)->map(fn ($e) => [
        'escola' => $e['escola']['nome'], 'inep' => $e['escola']['codigo_inep'],
        'turmas' => count($e['turmas']), 'matriculas' => count($e['matriculas']),
        'profissionais' => collect($e['pessoas'])->where('profissional', true)->count(),
    ]);
    $mostrar = $pendencias->take(500);
@endphp
<div class="space-y-6">
    <x-filament::section>
        <x-slot name="heading">Situação</x-slot>
        <div class="grid gap-4 md:grid-cols-4 text-sm">
            <div><div class="text-gray-500">Data de referência</div><div class="text-lg font-semibold">{{ $referencia?->format('d/m/Y') ?? '—' }}</div></div>
            <div><div class="text-gray-500">Matrículas na referência</div><div class="text-lg font-semibold">{{ $resumo->sum('matriculas') }}</div></div>
            <div><div class="text-gray-500">Erros / alertas</div>
                <div class="text-lg font-semibold"><span class="text-danger-600">{{ $erros }}</span> / <span class="text-warning-600">{{ $pendencias->count() - $erros }}</span></div></div>
            <div><div class="text-gray-500">Leiaute do INEP</div>
                <div class="text-lg font-semibold">{{ $leiaute ? 'Configurado ('.$leiaute->ano().')' : 'Não configurado' }}</div></div>
        </div>
        <p class="mt-3 text-xs text-gray-500">São declaradas as matrículas ativas na data de referência. Esta conferência antecipa os erros mais comuns, mas não substitui a crítica do Educacenso depois da importação.</p>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Escolas</x-slot>
        <table class="w-full text-sm">
            <thead><tr class="text-left text-gray-500"><th class="py-1">Escola</th><th>INEP</th><th class="text-right">Turmas</th><th class="text-right">Matrículas</th><th class="text-right">Profissionais</th></tr></thead>
            <tbody>
            @foreach ($resumo as $r)
                <tr class="border-t border-gray-100 dark:border-white/5"><td class="py-1">{{ $r['escola'] }}</td><td>{{ $r['inep'] ?? '—' }}</td>
                    <td class="text-right">{{ $r['turmas'] }}</td><td class="text-right">{{ $r['matriculas'] }}</td><td class="text-right">{{ $r['profissionais'] }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Pendências ({{ $pendencias->count() }})</x-slot>
        @if ($pendencias->isEmpty())
            <p class="text-sm text-success-600">Nenhuma pendência encontrada.</p>
        @else
            <table class="w-full text-sm">
                <thead><tr class="text-left text-gray-500"><th class="py-1">Nível</th><th>Onde</th><th>Item</th><th>Pendência</th></tr></thead>
                <tbody>
                @foreach ($mostrar as $p)
                    <tr class="border-t border-gray-100 dark:border-white/5 align-top">
                        <td class="py-1"><x-filament::badge :color="$p['nivel'] === 'erro' ? 'danger' : 'warning'">{{ $p['nivel'] === 'erro' ? 'Erro' : 'Alerta' }}</x-filament::badge></td>
                        <td>{{ $p['grupo'] }}</td>
                        <td>@if ($p['url'])<a href="{{ $p['url'] }}" target="_blank" class="text-primary-600 hover:underline">{{ $p['item'] }}</a>@else{{ $p['item'] }}@endif</td>
                        <td>{{ $p['mensagem'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @if ($pendencias->count() > $mostrar->count())
                <p class="mt-2 text-xs text-gray-500">Mostrando as primeiras {{ $mostrar->count() }}. Corrija e recarregue para ver as demais.</p>
            @endif
        @endif
    </x-filament::section>
</div>
