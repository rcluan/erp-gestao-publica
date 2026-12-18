@extends('documentos.layout')
@section('conteudo')
<p>
    <strong>{{ $grupo->nome }}</strong> — {{ $grupo->faixaRotulo() }}<br>
    <span class="muted">
        {{ $grupo->executor ?: 'Execução direta' }}{{ $grupo->local ? ' · '.$grupo->local : '' }}{{ $grupo->horario() ? ' · '.$grupo->horario() : '' }}<br>
        Orientador(a) social: {{ $grupo->orientador?->name ?? '—' }} · Técnico(a) de referência: {{ $grupo->tecnico?->name ?? '—' }}<br>
        Mês de referência: {{ $inicio->translatedFormat('F \d\e Y') }} · {{ $encontros->count() }} encontro(s)
    </span>
</p>

@if ($encontros->isEmpty())
    <p class="muted">Nenhum encontro registrado no mês.</p>
@else
    <table class="dados compacta">
        <tr>
            <th>Participante</th>
            @foreach ($encontros as $enc)
                <th class="nw" style="text-align: center">{{ $enc->data->format('d/m') }}</th>
            @endforeach
            <th style="text-align: center">Presença</th>
        </tr>
        @foreach ($participantes as $insc)
            @php
                $marcas = $encontros->map(fn ($enc) => $enc->presencas->firstWhere('inscricao_id', $insc->id)?->presente);
                $registradas = $marcas->filter(fn ($m) => $m !== null)->count();
                $presentes = $marcas->filter(fn ($m) => $m === true)->count();
            @endphp
            <tr>
                <td>{{ $insc->pessoa->nomeExibicao() }}{{ $insc->prioritario ? ' *' : '' }}</td>
                @foreach ($marcas as $m)
                    <td style="text-align: center">{{ $m === null ? '—' : ($m ? 'P' : 'F') }}</td>
                @endforeach
                <td class="nw" style="text-align: center">{{ $registradas ? round(100 * $presentes / $registradas).'%' : '—' }}</td>
            </tr>
        @endforeach
    </table>
    <p class="muted">P = presente · F = falta · — = não inscrito(a) na data · * público prioritário</p>

    <h2>Temas dos encontros</h2>
    <table class="dados compacta">
        <tr><th>Data</th><th>Tema / atividade</th><th>Presentes</th></tr>
        @foreach ($encontros as $enc)
            <tr><td class="nw">{{ $enc->data->format('d/m/Y') }}</td><td>{{ $enc->tema }}</td>
                <td class="nw">{{ $enc->presencas->where('presente', true)->count() }} de {{ $enc->presencas->count() }}</td></tr>
        @endforeach
    </table>
@endif
@endsection
