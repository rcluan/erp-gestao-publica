<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * O Filament injeta parâmetros de closures pelo NOME ($record, $state, $query...) ou pelo TIPO.
 * Um parâmetro como "fn ($q)" ou "fn ($f)" chega null e só quebra em tempo de execução.
 * Este teste varre o código dos painéis e acusa parâmetros sem tipo com nome não injetável.
 */
class ClosuresFilamentTest extends TestCase
{
    /** Nomes que o Filament resolve (componentes, colunas, ações, filtros, tabelas). */
    private const NOMES_INJETAVEIS = [
        'record', 'state', 'get', 'set', 'operation', 'query', 'data', 'livewire', 'component', 'value',
        'search', 'arguments', 'table', 'action', 'model', 'schema', 'values', 'old', 'rawState', 'context',
        'column', 'filter', 'records', 'label', 'keys', 'mountedActions',
    ];

    /** Métodos de Collection/Eloquent/Query, cujos closures não passam pelo Filament. */
    private const METODOS_NAO_FILAMENT = [
        'where', 'orWhere', 'whereHas', 'orWhereHas', 'whereDoesntHave', 'when', 'unless', 'map', 'mapWithKeys',
        'filter', 'reject', 'each', 'sortBy', 'sum', 'first', 'contains', 'groupBy', 'transform', 'flatMap',
        'withCount', 'with', 'has', 'doesntHave', 'tap', 'pipe', 'every', 'search', 'keyBy', 'partition',
        'listen', 'run', 'transaction', 'creating', 'created', 'updating', 'updated', 'saving', 'array_map',
        'set', 'get', 'remember', 'pluck', 'mapToGroups', 'once', 'whereExists', 'whereNotExists',
    ];

    public function test_closures_do_filament_usam_parametros_injetaveis(): void
    {
        $raiz = dirname(__DIR__, 2);
        $arquivos = array_merge(
            $this->php("{$raiz}/app/Filament"),
            $this->php("{$raiz}/app/Providers/Filament"),
            ...array_map(fn ($d) => $this->php($d), glob("{$raiz}/Modules/*/app/Filament", GLOB_ONLYDIR) ?: []),
        );

        $problemas = [];
        foreach ($arquivos as $arquivo) {
            foreach (file($arquivo) as $n => $linha) {
                preg_match_all('/(?:->|::)(\w+)\(\s*(?:\w+:\s*)?fn\s*\(([^)]*)\)/', $linha, $m, PREG_SET_ORDER);
                foreach ($m as [, $metodo, $params]) {
                    if (in_array($metodo, self::METODOS_NAO_FILAMENT, true)) {
                        continue;
                    }
                    foreach (array_filter(array_map('trim', explode(',', $params))) as $param) {
                        // "Tipo $nome" é resolvido por tipo; só checamos parâmetros sem tipo
                        if (preg_match('/^(?:\?)?\$(\w+)/', $param, $p) && ! in_array($p[1], self::NOMES_INJETAVEIS, true)) {
                            $problemas[] = substr($arquivo, strlen($raiz) + 1).':'.($n + 1)." ->{$metodo}(fn ({$param}))";
                        }
                    }
                }
            }
        }

        $this->assertSame([], $problemas, "Parâmetros que o Filament não injeta (use \$record/\$state/\$query... ou declare o tipo):\n".implode("\n", $problemas));
    }

    /** @return list<string> */
    private function php(string $dir): array
    {
        if (! is_dir($dir)) {
            return [];
        }

        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir));

        return array_values(array_map('strval', array_filter(iterator_to_array($it), fn ($f) => $f->getExtension() === 'php')));
    }
}
