@php
    $matricula = $getRecord();
    $r = \Modules\Educacao\Services\Rendimento::de($matricula);
    $periodos = $matricula->anoLetivo->periodos;
    $freq = $r->frequencia();
    $boletim = $r->boletim();
    $min = (float) $matricula->anoLetivo->frequencia_minima;
@endphp
<div class="text-sm">
    <p class="mb-3">
        Frequência geral:
        <strong @class(['text-danger-600' => $r->infrequente()])>{{ $freq['percentual'] !== null ? number_format($freq['percentual'], 1, ',', '.').'%' : 'sem registros' }}</strong>
        ({{ $freq['faltas'] }} falta(s) em {{ $freq['total'] }} aula(s); mínimo {{ number_format($min, 0) }}%)
        @if ($r->infrequente())
            <span class="text-danger-600 font-semibold">— abaixo da frequência mínima</span>
        @endif
    </p>
    @if ($matricula->serie->avaliacao_conceitual)
        @forelse ($boletim->first()['pareceres'] as $numero => $parecer)
            <p class="mb-2"><strong>{{ $periodos->firstWhere('numero', $numero)?->nome }}:</strong> {{ $parecer }}</p>
        @empty
            <p class="text-gray-500">Nenhum parecer lançado.</p>
        @endforelse
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-white/10">
                        <th class="py-2 pe-3">Componente</th>
                        @foreach ($periodos as $p)
                            <th class="py-2 px-2 text-center">{{ $p->numero }}º</th>
                        @endforeach
                        <th class="py-2 px-2 text-center">Média</th>
                        <th class="py-2 px-2 text-center">Freq.</th>
                        <th class="py-2 px-2">Situação</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($boletim as $linha)
                        <tr class="border-b border-gray-100 dark:border-white/5">
                            <td class="py-1.5 pe-3">{{ $linha['componente'] }}</td>
                            @foreach ($periodos as $p)
                                <td class="py-1.5 px-2 text-center">{{ isset($linha['notas'][$p->numero]) ? number_format($linha['notas'][$p->numero], 1, ',', '') : '—' }}</td>
                            @endforeach
                            <td @class(['py-1.5 px-2 text-center font-semibold', 'text-danger-600' => $linha['abaixo_da_media']])>
                                {{ $linha['media'] !== null ? number_format($linha['media'], 1, ',', '') : '—' }}
                            </td>
                            <td class="py-1.5 px-2 text-center">{{ $linha['frequencia'] !== null ? number_format($linha['frequencia'], 0).'%' : '—' }}</td>
                            <td class="py-1.5 px-2">{{ ['em_curso' => 'Em curso', 'aprovado' => 'Aprovado', 'reprovado' => 'Reprovado'][$linha['situacao']] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
