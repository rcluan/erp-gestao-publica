<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

/**
 * Órgão contratante (prefeitura, secretaria, autarquia, câmara...).
 * Cada órgão tem seu próprio schema PostgreSQL (tenant_<id>).
 *
 * Atributos extras de white-label (cor_primaria, brasao_path, nome_exibicao)
 * ficam na coluna JSON "data" (VirtualColumn do stancl/tenancy).
 *
 * @property string $id
 * @property string $nome
 * @property string $tipo
 * @property ?string $cnpj
 * @property ?string $uf
 * @property ?string $municipio_ibge
 * @property bool $ativo
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    public const TIPOS = [
        'prefeitura' => 'Prefeitura',
        'secretaria' => 'Secretaria',
        'autarquia' => 'Autarquia / Fundação',
        'camara' => 'Câmara Municipal',
        'consorcio' => 'Consórcio Público',
        'estado' => 'Órgão Estadual',
    ];

    protected $attributes = [
        'tipo' => 'prefeitura',
        'ativo' => true,
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public static function getCustomColumns(): array
    {
        return ['id', 'nome', 'tipo', 'cnpj', 'uf', 'municipio_ibge', 'ativo', 'created_at', 'updated_at'];
    }

    public function modulos(): HasMany
    {
        return $this->hasMany(TenantModulo::class, 'tenant_id');
    }

    /** Memo por instância: o menu consulta a licença várias vezes por requisição. */
    protected ?array $modulosAtivosCache = null;

    /** Slugs dos módulos com licença ativa e vigente. */
    public function modulosAtivos(): array
    {
        return $this->modulosAtivosCache ??= $this->modulos()
            ->where('ativo', true)
            ->where(fn ($q) => $q->whereNull('valido_ate')->orWhereDate('valido_ate', '>=', now()))
            ->pluck('modulo')
            ->all();
    }

    public function refresh()
    {
        $this->modulosAtivosCache = null;

        return parent::refresh();
    }

    public function temModulo(string $modulo): bool
    {
        return in_array($modulo, $this->modulosAtivos(), true);
    }

    public function nomeExibicao(): string
    {
        return $this->getAttribute('nome_exibicao') ?: $this->nome;
    }
}
