<?php

namespace App\Actions;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use ZipArchive;

/**
 * Exportação completa dos dados de um órgão (portabilidade ao fim do contrato / LGPD).
 *
 * Gera um .zip em storage/app/private/exportacoes com:
 *  - dump.sql         pg_dump do schema do órgão (restauração em qualquer PostgreSQL ≥ 16)
 *  - csv/<tabela>.csv dados em formato aberto (UTF-8, separador vírgula, com cabeçalho)
 *  - dicionario.json  tabelas, colunas e tipos
 *  - orgao.json       cadastro do órgão, domínios e licenças (dados do schema central)
 *  - arquivos/        anexos armazenados pelo órgão
 *  - LEIAME.txt
 * e um <arquivo>.zip.sha256 ao lado, para conferência de integridade.
 */
class ExportarOrgao
{
    /** Tabelas internas do framework: vão no dump.sql, mas não viram CSV. */
    private const TABELAS_INTERNAS = ['migrations', 'password_reset_tokens'];

    /** Credenciais nunca saem da plataforma (nem no CSV, nem no dump). */
    private const COLUNAS_SIGILOSAS = ['users' => ['password', 'remember_token']];

    public function __invoke(Tenant $tenant): string
    {
        $schema = $tenant->database()->getName();
        $carimbo = now()->format('Ymd_His');
        $base = storage_path("app/private/exportacoes/{$tenant->id}_{$carimbo}");
        $zipPath = "{$base}.zip";

        File::ensureDirectoryExists("{$base}/csv");

        try {
            $this->dumpSql($schema, "{$base}/dump.sql");
            $tabelas = $this->exportarCsv($schema, "{$base}/csv");
            File::put("{$base}/dicionario.json", $this->json($this->dicionario($schema, $tabelas)));
            File::put("{$base}/orgao.json", $this->json($this->dadosCentrais($tenant)));
            $this->copiarArquivos($tenant, "{$base}/arquivos");
            File::put("{$base}/LEIAME.txt", $this->leiame($tenant, $schema, $tabelas));

            $this->compactar($base, $zipPath);
            File::put("{$zipPath}.sha256", hash_file('sha256', $zipPath).'  '.basename($zipPath)."\n");
        } finally {
            File::deleteDirectory($base);
        }

        return $zipPath;
    }

    private function dumpSql(string $schema, string $destino): void
    {
        $cfg = config('database.connections.'.config('tenancy.database.central_connection'));

        $resultado = Process::env(['PGPASSWORD' => $cfg['password']])
            ->timeout(3600)
            ->run([
                'pg_dump', '--host', $cfg['host'], '--port', (string) $cfg['port'],
                '--username', $cfg['username'], '--dbname', $cfg['database'],
                '--schema', $schema, '--no-owner', '--no-privileges', '--file', $destino,
                '--exclude-table-data', "{$schema}.password_reset_tokens",
            ]);

        if ($resultado->failed()) {
            throw new RuntimeException('pg_dump falhou: '.$resultado->errorOutput());
        }

        $this->posProcessarDump($schema, $destino);
    }

    /**
     * Ajustes no dump, linha a linha (streaming):
     *  - remove "SET transaction_timeout" (emitido pelo pg_dump 17; o PostgreSQL 16 não reconhece);
     *  - no bloco "COPY <schema>.users (...) FROM stdin;", troca hash de senha e remember_token
     *    por valores inutilizáveis. O órgão restaura os usuários e redefine as senhas.
     */
    private function posProcessarDump(string $schema, string $arquivo): void
    {
        $entrada = fopen($arquivo, 'r');
        $saida = fopen("{$arquivo}.tmp", 'w');
        $indices = null;

        while (($linha = fgets($entrada)) !== false) {
            if (str_starts_with($linha, 'SET transaction_timeout')) {
                continue;
            }

            if ($indices === null && preg_match('/^COPY "?'.preg_quote($schema, '/').'"?\.users \((.+)\) FROM stdin;$/', rtrim($linha), $m)) {
                $cols = array_map(fn ($c) => trim($c, ' "'), explode(',', $m[1]));
                $indices = array_intersect($cols, self::COLUNAS_SIGILOSAS['users']); // índice => coluna
            } elseif (is_array($indices) && rtrim($linha, "\n") === '\\.') {
                $indices = false; // fim do bloco users
            } elseif (is_array($indices)) {
                $campos = explode("\t", rtrim($linha, "\n"));
                foreach ($indices as $i => $coluna) {
                    // password é NOT NULL: marcador que nunca valida como hash (força redefinição)
                    $campos[$i] = $coluna === 'password' ? '!senha-removida-na-exportacao' : '\\N';
                }
                $linha = implode("\t", $campos)."\n";
            }

            fwrite($saida, $linha);
        }

        fclose($entrada);
        fclose($saida);
        rename("{$arquivo}.tmp", $arquivo);
    }

    /** @return list<string> */
    private function exportarCsv(string $schema, string $dir): array
    {
        $tabelas = DB::table('information_schema.tables')
            ->where('table_schema', $schema)->where('table_type', 'BASE TABLE')
            ->whereNotIn('table_name', self::TABELAS_INTERNAS)
            ->orderBy('table_name')->pluck('table_name')->all();

        foreach ($tabelas as $tabela) {
            $arquivo = fopen("{$dir}/{$tabela}.csv", 'w');
            $colunas = $this->colunas($schema, $tabela)->pluck('column_name')->all();
            fputcsv($arquivo, $colunas, escape: '');

            // cursor(): não carrega a tabela inteira em memória
            foreach (DB::table("{$schema}.{$tabela}")->select($colunas)->orderBy($colunas[0])->cursor() as $linha) {
                fputcsv($arquivo, array_map(
                    fn ($v) => is_bool($v) ? ($v ? 'true' : 'false') : $v,
                    array_values((array) $linha),
                ), escape: '');
            }

            fclose($arquivo);
        }

        return $tabelas;
    }

    private function colunas(string $schema, string $tabela)
    {
        return DB::table('information_schema.columns')
            ->where('table_schema', $schema)->where('table_name', $tabela)
            ->whereNotIn('column_name', self::COLUNAS_SIGILOSAS[$tabela] ?? [])
            ->orderBy('ordinal_position')
            ->get(['column_name', 'data_type', 'is_nullable']);
    }

    private function dicionario(string $schema, array $tabelas): array
    {
        return collect($tabelas)->mapWithKeys(fn ($t) => [$t => $this->colunas($schema, $t)->map(fn ($c) => [
            'coluna' => $c->column_name,
            'tipo' => $c->data_type,
            'aceita_nulo' => $c->is_nullable === 'YES',
        ])->all()])->all();
    }

    private function dadosCentrais(Tenant $tenant): array
    {
        return [
            'orgao' => collect($tenant->getAttributes())->except(['data'])->all() + [
                'nome_exibicao' => $tenant->nome_exibicao,
                'cor_primaria' => $tenant->cor_primaria,
            ],
            'dominios' => $tenant->domains()->pluck('domain')->all(),
            'licencas' => $tenant->modulos()->get(['modulo', 'ativo', 'valido_ate', 'created_at'])->toArray(),
            'exportado_em' => now()->toIso8601String(),
        ];
    }

    private function copiarArquivos(Tenant $tenant, string $destino): void
    {
        $origem = storage_path(config('tenancy.filesystem.suffix_base').$tenant->id);

        File::isDirectory($origem)
            ? File::copyDirectory($origem, $destino)
            : File::ensureDirectoryExists($destino);
    }

    private function compactar(string $dir, string $zipPath): void
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Não foi possível criar {$zipPath}");
        }

        foreach (File::allFiles($dir) as $arquivo) {
            $zip->addFile($arquivo->getPathname(), $arquivo->getRelativePathname());
        }
        foreach (File::directories($dir) as $sub) {
            $zip->addEmptyDir(basename($sub));
        }

        $zip->close();
    }

    private function leiame(Tenant $tenant, string $schema, array $tabelas): string
    {
        $lista = implode("\n", array_map(fn ($t) => "  - csv/{$t}.csv", $tabelas));

        return <<<TXT
        EXPORTAÇÃO DE DADOS — {$tenant->nome}
        Gerado em: {$this->agora()}

        Conteúdo:
        - dump.sql        Cópia integral do schema "{$schema}" (PostgreSQL). Para restaurar:
                          psql -d <banco> -f dump.sql
        - csv/            Uma planilha por tabela (UTF-8, separada por vírgula, com cabeçalho):
        {$lista}
        - dicionario.json Descrição das colunas e tipos de cada tabela.
        - orgao.json      Dados cadastrais do órgão, domínios e módulos licenciados.
        - arquivos/       Documentos e anexos enviados ao sistema.

        A integridade do pacote pode ser conferida com o arquivo .sha256 que o acompanha:
            sha256sum -c <arquivo>.zip.sha256

        ATENÇÃO: contém dados pessoais protegidos pela LGPD (Lei 13.709/2018).
        Armazene e transmita apenas por canais seguros.
        TXT;
    }

    private function agora(): string
    {
        return now()->format('d/m/Y H:i:s');
    }

    private function json(array $dados): string
    {
        return json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
