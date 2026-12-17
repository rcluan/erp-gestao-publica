<?php

namespace Modules\Educacao\Educacenso;

use DateTimeInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Monta o arquivo de migração a partir da coleta semântica e do leiaute do ano.
 *
 * Campo do leiaute: string "caminho" (valor do item) ou array com:
 *   fixo      valor constante (ex.: tipo de registro "00")
 *   valor     caminho no item (ex.: "codigo_inep"); "escola.x" lê a escola; "turma.x" e "pessoa.x" seguem as referências
 *   dominio   converte o valor semântico no código do INEP (seção "dominios" do leiaute)
 *   formato   texto | maiusculo (sem acento) | numero | data (dd/mm/aaaa) | booleano (1/0)
 *   tamanho   corta no tamanho máximo
 *   expandir  lista de opções: uma coluna 1/0 por opção, conforme o valor (lista) contenha a opção
 */
class Gerador
{
    public function gerar(array $coleta, Leiaute $leiaute): string
    {
        $linhas = [];

        foreach ($coleta as $escola) {
            $contexto = [
                'escola' => $escola['escola'],
                'turmas' => collect($escola['turmas'])->keyBy('id')->all(),
                'pessoas' => collect($escola['pessoas'])->keyBy('id')->all(),
            ];
            foreach ($leiaute->registrosPorEscola() as $registro) {
                $itens = $registro['fonte'] === 'escola' ? [$escola['escola']] : ($escola[$registro['fonte']] ?? []);
                foreach ($itens as $item) {
                    $linhas[] = $this->linha($registro['campos'], $item, $contexto, $leiaute);
                }
            }
        }
        foreach ($leiaute->registrosFinais() as $registro) {
            $linhas[] = $this->linha($registro['campos'], [], [], $leiaute);
        }

        $conteudo = implode($leiaute->quebraDeLinha(), $linhas).$leiaute->quebraDeLinha();

        return $leiaute->codificacao() === 'UTF-8' ? $conteudo : mb_convert_encoding($conteudo, $leiaute->codificacao(), 'UTF-8');
    }

    private function linha(array $campos, array $item, array $contexto, Leiaute $leiaute): string
    {
        $valores = [];
        foreach ($campos as $campo) {
            $campo = is_string($campo) ? ['valor' => $campo] : $campo;

            if (isset($campo['expandir'])) {
                $lista = (array) $this->ler($campo['valor'], $item, $contexto);
                foreach ($campo['expandir'] as $opcao) {
                    $valores[] = in_array($opcao, $lista, true) ? '1' : '0';
                }

                continue;
            }

            $valor = array_key_exists('fixo', $campo) ? $campo['fixo'] : $this->ler($campo['valor'], $item, $contexto);
            if (isset($campo['dominio'])) {
                $valor = $leiaute->codigo($campo['dominio'], $valor);
            }
            $valores[] = $this->formatar($valor, $campo['formato'] ?? 'texto', $campo['tamanho'] ?? null);
        }

        return implode($leiaute->separador(), $valores);
    }

    private function ler(string $caminho, array $item, array $contexto): mixed
    {
        [$raiz, $resto] = array_pad(explode('.', $caminho, 2), 2, null);

        return match ($raiz) {
            'escola' => Arr::get($contexto['escola'] ?? [], $resto),
            'turma' => Arr::get($contexto['turmas'][$item['turma_id'] ?? null] ?? [], $resto),
            'pessoa' => Arr::get($contexto['pessoas'][$item['pessoa_id'] ?? null] ?? [], $resto),
            default => Arr::get($item, $caminho),
        };
    }

    private function formatar(mixed $valor, string $formato, ?int $tamanho): string
    {
        if ($valor === null || $valor === '' || $valor === []) {
            return '';
        }

        $texto = match ($formato) {
            'data' => $valor instanceof DateTimeInterface ? $valor->format('d/m/Y') : (string) $valor,
            'booleano' => $valor ? '1' : '0',
            'numero' => preg_replace('/\D/', '', (string) $valor),
            'maiusculo' => Str::upper(Str::ascii($this->limpar((string) $valor))),
            default => $this->limpar(is_array($valor) ? implode(',', $valor) : (string) $valor),
        };

        return $tamanho ? mb_substr($texto, 0, $tamanho) : $texto;
    }

    /** O separador e quebras de linha nunca podem aparecer dentro de um campo. */
    private function limpar(string $texto): string
    {
        return trim(preg_replace('/\s+/', ' ', str_replace(['|', "\r", "\n"], ' ', $texto)));
    }
}
