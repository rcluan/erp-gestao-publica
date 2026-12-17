# Leiautes do Educacenso

Cada arquivo `<ano>.php` descreve o leiaute de importação da 1ª etapa (Matrícula Inicial) daquele ano. O INEP publica um leiaute novo a cada Censo. A tela **Educação → Censo Escolar** só libera a geração do arquivo quando existe o leiaute do ano letivo.

O sistema guarda valores semânticos, por exemplo `raca_cor = parda` e `etapa = ef_3` (ver `Modules\Educacao\Support\Censo` e `App\Models\Pessoa`). O leiaute converte esses valores nos códigos do INEP.

```php
<?php // 2027.php: transcrito do "Leiaute de importação — Matrícula Inicial 2027" do INEP

return [
    'ano' => 2027,
    'separador' => '|',
    'quebra_linha' => "\n",
    'codificacao' => 'UTF-8',          // ou 'ISO-8859-1', conforme o INEP
    'por_escola' => [                  // ordem dos registros dentro de cada escola
        ['registro' => '00', 'fonte' => 'escola', 'campos' => [
            ['fixo' => '00'],
            ['valor' => 'codigo_inep', 'tamanho' => 8],
            ['valor' => 'situacao_funcionamento', 'dominio' => 'situacao_funcionamento'],
            ['valor' => 'ano_letivo_inicio', 'formato' => 'data'],
            // ...
        ]],
        ['registro' => '20', 'fonte' => 'turmas', 'campos' => [/* ... */]],
        ['registro' => '30', 'fonte' => 'pessoas', 'campos' => [
            ['fixo' => '30'], ['valor' => 'escola.codigo_inep'], ['valor' => 'id'],
            ['valor' => 'nome', 'formato' => 'maiusculo', 'tamanho' => 100],
            ['valor' => 'deficiencias', 'expandir' => ['cegueira', 'baixa_visao', /* ...na ordem do leiaute */]],
        ]],
        ['registro' => '40', 'fonte' => 'gestores', 'campos' => [/* ... */]],
        ['registro' => '50', 'fonte' => 'docencias', 'campos' => [/* 'pessoa.id', 'turma.id', ... */]],
        ['registro' => '60', 'fonte' => 'matriculas', 'campos' => [/* ... */]],
    ],
    'final' => [['registro' => '99', 'campos' => [['fixo' => '99']]]],
    'dominios' => [
        'raca_cor' => ['nao_declarada' => 0, 'branca' => 1, /* ... */],
        'etapa' => ['creche' => 1, /* ... */],
    ],
];
```

**Fontes** (`fonte`) e os campos de cada uma estão em `Modules\Educacao\Educacenso\Coleta`: `escola`, `turmas`, `pessoas` (uma linha por pessoa física, com papel de aluno e/ou profissional), `gestores`, `docencias` e `matriculas`. Em gestores, docências e matrículas, `pessoa.x` e `turma.x` leem a pessoa e a turma referenciadas.

**Formatos:** `texto` (padrão), `maiusculo` (sem acento), `numero`, `data` (dd/mm/aaaa) e `booleano` (1/0). Campos vazios saem vazios entre separadores. O caractere separador e as quebras de linha são removidos dos valores.

Um valor semântico sem código no domínio gera erro com o nome do domínio. É assim que se percebe quando o leiaute do ano precisa de um código novo.
