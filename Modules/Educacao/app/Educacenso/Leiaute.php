<?php

namespace Modules\Educacao\Educacenso;

use InvalidArgumentException;

/**
 * Leiaute de importação do Educacenso de um ano (o INEP publica um novo a cada Censo).
 * Arquivos em Modules/Educacao/resources/educacenso/leiautes/<ano>.php; formato no README da pasta.
 */
class Leiaute
{
    private function __construct(public readonly array $definicao)
    {
        foreach (['ano', 'por_escola'] as $chave) {
            if (! isset($definicao[$chave])) {
                throw new InvalidArgumentException("Leiaute sem a chave \"{$chave}\".");
            }
        }
    }

    public static function pasta(): string
    {
        return config('educacao.educacenso_leiautes') ?? module_path('Educacao', 'resources/educacenso/leiautes');
    }

    public static function doAno(int $ano): ?self
    {
        $arquivo = static::pasta()."/{$ano}.php";

        return is_file($arquivo) ? new self(require $arquivo) : null;
    }

    public static function deArray(array $definicao): self
    {
        return new self($definicao);
    }

    /** @return list<int> anos com leiaute disponível */
    public static function disponiveis(): array
    {
        return collect(glob(static::pasta().'/*.php') ?: [])->map(fn ($f) => (int) basename($f, '.php'))->filter()->sort()->values()->all();
    }

    public function ano(): int
    {
        return (int) $this->definicao['ano'];
    }

    public function separador(): string
    {
        return $this->definicao['separador'] ?? '|';
    }

    public function quebraDeLinha(): string
    {
        return $this->definicao['quebra_linha'] ?? "\n";
    }

    public function codificacao(): string
    {
        return $this->definicao['codificacao'] ?? 'UTF-8';
    }

    /** @return list<array{registro: string, fonte: string, campos: list<string|array>}> */
    public function registrosPorEscola(): array
    {
        return $this->definicao['por_escola'];
    }

    /** @return list<array{registro: string, campos: list<string|array>}> */
    public function registrosFinais(): array
    {
        return $this->definicao['final'] ?? [];
    }

    public function codigo(string $dominio, mixed $valor): mixed
    {
        $tabela = $this->definicao['dominios'][$dominio] ?? throw new InvalidArgumentException("Domínio \"{$dominio}\" não está no leiaute {$this->ano()}.");

        return $valor === null || $valor === '' ? null : ($tabela[$valor] ?? throw new InvalidArgumentException(
            "Valor \"{$valor}\" sem código no domínio \"{$dominio}\" do leiaute {$this->ano()}."
        ));
    }
}
