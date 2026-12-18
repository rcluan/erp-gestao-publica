@php
    $matricula = $getRecord();
    $r = \Modules\Educacao\Services\Rendimento::de($matricula);
    $periodos = $matricula->anoLetivo->periodos;
    $freq = $r->frequencia();
    $boletim = $r->boletim();
    $min = (float) $matricula->anoLetivo->frequencia_minima;
    // Estilos inline: o CSS compilado do Filament não traz utilitários Tailwind arbitrários das views do módulo
    $vermelho = 'color: rgb(220 38 38);';
    $cel = 'padding: .35rem .5rem; border-bottom: 1px solid rgba(127,127,127,.15);';
    $centro = 'text-align: center;';
@endphp
<div style="font-size: .875rem;">
    <p style="margin-bottom: .75rem;">
        Frequência geral:
        <strong @style([$vermelho => $r->infrequente()])>{{ $freq['percentual'] !== null ? number_format($freq['percentual'], 1, ',', '.').'%' : 'sem registros' }}</strong>
        ({{ $freq['faltas'] }} falta(s) em {{ $freq['total'] }} aula(s); mínimo {{ number_format($min, 0) }}%)
        @if ($r->infrequente())
            <span style="{{ $vermelho }} font-weight: 600;">— abaixo da frequência mínima</span>
        @endif
    </p>
    @if ($matricula->serie->avaliacao_conceitual)
        @forelse ($boletim->first()['pareceres'] as $numero => $parecer)
            <p style="margin-bottom: .5rem;"><strong>{{ $periodos->firstWhere('numero', $numero)?->nome }}:</strong> {{ $parecer }}</p>
        @empty
            <p style="color: rgb(107 114 128);">Nenhum parecer lançado.</p>
        @endforelse
    @else
        <div style="overflow-x: auto;">
            <table style="width: 100%; text-align: left; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="{{ $cel }}">Componente</th>
                        @foreach ($periodos as $p)
                            <th style="{{ $cel }} {{ $centro }}">{{ $p->numero }}º</th>
                        @endforeach
                        <th style="{{ $cel }} {{ $centro }}">Média</th>
                        <th style="{{ $cel }} {{ $centro }}">Freq.</th>
                        <th style="{{ $cel }}">Situação</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($boletim as $linha)
                        <tr>
                            <td style="{{ $cel }}">{{ $linha['componente'] }}</td>
                            @foreach ($periodos as $p)
                                <td style="{{ $cel }} {{ $centro }}">{{ isset($linha['notas'][$p->numero]) ? number_format($linha['notas'][$p->numero], 1, ',', '') : '—' }}</td>
                            @endforeach
                            <td style="{{ $cel }} {{ $centro }} font-weight: 600; {{ $linha['abaixo_da_media'] ? $vermelho : '' }}">
                                {{ $linha['media'] !== null ? number_format($linha['media'], 1, ',', '') : '—' }}
                            </td>
                            <td style="{{ $cel }} {{ $centro }}">{{ $linha['frequencia'] !== null ? number_format($linha['frequencia'], 0).'%' : '—' }}</td>
                            <td style="{{ $cel }}">{{ ['em_curso' => 'Em curso', 'aprovado' => 'Aprovado', 'reprovado' => 'Reprovado'][$linha['situacao']] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
