<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Verificação de documento — {{ $orgao }}</title>
<style>
    body { font-family: system-ui, sans-serif; background: #f3f4f6; color: #111; margin: 0; padding: 24px; }
    main { max-width: 560px; margin: 40px auto; background: #fff; border-radius: 12px; padding: 28px; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
    h1 { font-size: 1.2rem; margin: 0 0 4px; }
    .orgao { color: #555; margin-bottom: 20px; }
    form { display: flex; gap: 8px; margin-bottom: 20px; }
    input { flex: 1; padding: 10px; border: 1px solid #ccc; border-radius: 8px; font-size: 1rem; text-transform: uppercase; }
    button { padding: 10px 16px; border: 0; border-radius: 8px; background: #1d4ed8; color: #fff; font-size: 1rem; cursor: pointer; }
    .ok { border-left: 4px solid #16a34a; background: #f0fdf4; padding: 14px; border-radius: 6px; }
    .erro { border-left: 4px solid #dc2626; background: #fef2f2; padding: 14px; border-radius: 6px; }
    dl { display: grid; grid-template-columns: max-content 1fr; gap: 6px 14px; margin: 12px 0 0; }
    dt { color: #555; }
    dd { margin: 0; font-weight: 600; }
</style>
</head>
<body>
<main>
    <h1>Verificação de autenticidade de documento</h1>
    <div class="orgao">{{ $orgao }}</div>
    <form method="get" action="{{ url('/verificar') }}">
        <input name="codigo" value="{{ $codigo }}" placeholder="XXXX-XXXX-XXXX" maxlength="14" required aria-label="Código de verificação">
        <button type="submit">Verificar</button>
    </form>
    @if ($documento && $documento->cancelado_em)
        <div class="erro"><strong>Documento cancelado</strong> em {{ $documento->cancelado_em->format('d/m/Y') }}. Ele não tem mais validade.</div>
    @elseif ($documento)
        <div class="ok">
            <strong>Documento autêntico.</strong> Emitido por este órgão.
            <dl>
                <dt>Documento</dt><dd>{{ $documento->titulo }}</dd>
                <dt>Emitido em</dt><dd>{{ $documento->created_at->format('d/m/Y H:i') }}</dd>
                @foreach ($documento->resumo ?? [] as $rotulo => $valor)
                    <dt>{{ $rotulo }}</dt><dd>{{ $valor }}</dd>
                @endforeach
            </dl>
        </div>
    @elseif ($codigo)
        <div class="erro"><strong>Código não encontrado.</strong> Confira se foi digitado corretamente.</div>
    @endif
</main>
</body>
</html>
