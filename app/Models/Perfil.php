<?php

namespace App\Models;

use App\Support\Modulos\Modulos;
use Illuminate\Database\Eloquent\Builder;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Permission\Models\Role;

/** Perfil de acesso (papel do spatie/permission) com rótulo e descrição editáveis pelo órgão. */
class Perfil extends Role implements Auditable
{
    use AuditableTrait;

    public const ADMINISTRADOR = 'administrador';

    protected $fillable = ['name', 'guard_name', 'rotulo', 'descricao', 'modulo'];

    public function nomeExibicao(): string
    {
        return $this->rotulo ?: $this->name;
    }

    public function protegido(): bool
    {
        return $this->name === self::ADMINISTRADOR;
    }

    /** Perfis criados pelo órgão + padrões de módulos licenciados. */
    public function scopeDisponiveis(Builder $query): Builder
    {
        $modulos = collect(Modulos::catalogo())->keys()->filter(fn ($m) => Modulos::habilitado($m))->all();

        return $query->where(fn ($q) => $q->whereNull('modulo')->orWhereIn('modulo', $modulos));
    }
}
