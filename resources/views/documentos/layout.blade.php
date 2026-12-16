<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>{{ $titulo }}</title>
<style>
    @page { margin: 3.4cm 1.6cm 2.2cm 1.6cm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 10pt; color: #111; }
    header { position: fixed; top: -2.9cm; left: 0; right: 0; height: 2.5cm; border-bottom: 1px solid #444; }
    header table { width: 100%; border-collapse: collapse; }
    header td { vertical-align: middle; }
    header .brasao { width: 2.1cm; }
    header .brasao img { max-height: 2cm; max-width: 2cm; }
    header .orgao { font-size: 12pt; font-weight: bold; text-transform: uppercase; }
    header .sub { font-size: 9pt; color: #333; }
    footer { position: fixed; bottom: -1.7cm; left: 0; right: 0; height: 1.4cm; border-top: 1px solid #999; font-size: 7.5pt; color: #444; }
    footer table { width: 100%; }
    h1 { font-size: 13pt; text-align: center; text-transform: uppercase; margin: 0 0 14pt; }
    h2 { font-size: 10.5pt; margin: 12pt 0 4pt; border-bottom: 1px solid #ccc; padding-bottom: 2pt; }
    table.dados { width: 100%; border-collapse: collapse; }
    table.dados th, table.dados td { border: 1px solid #999; padding: 3pt 4pt; text-align: left; vertical-align: top; }
    table.dados th { background: #eee; font-weight: bold; }
    table.compacta th, table.compacta td { padding: 1.5pt 2pt; font-size: 8pt; }
    .c { text-align: center !important; }
    .r { text-align: right !important; white-space: nowrap; }
    .nw { white-space: nowrap; }
    .alerta { color: #b91c1c; font-weight: bold; }
    .muted { color: #666; }
    .texto { text-align: justify; line-height: 1.7; font-size: 11pt; }
    .assinatura { margin-top: 50pt; text-align: center; }
    .assinatura .linha { border-top: 1px solid #111; width: 8cm; margin: 0 auto 2pt; }
    .rotulo { font-size: 7.5pt; color: #555; text-transform: uppercase; display: block; }
</style>
</head>
<body>
<header>
    <table><tr>
        @if ($brasao)<td class="brasao"><img src="{{ $brasao }}"></td>@endif
        <td>
            <div class="orgao">{{ $orgao }}</div>
            @foreach ($cabecalho as $linha)
                <div class="sub">{{ $linha }}</div>
            @endforeach
        </td>
    </tr></table>
</header>
<footer>
    <table><tr>
        <td>
            Emitido em {{ $emitidoEm->format('d/m/Y H:i') }}@if ($emitidoPor) por {{ $emitidoPor }}@endif.
            @if ($documento)
                <br>Código de verificação: <strong>{{ $documento->codigo }}</strong> — confira a autenticidade em {{ $urlVerificacao }}
            @endif
        </td>
        <td style="width: 3cm"></td>
    </tr></table>
</footer>
<main>
    <h1>{{ $titulo }}</h1>
    @yield('conteudo')
</main>
</body>
</html>
