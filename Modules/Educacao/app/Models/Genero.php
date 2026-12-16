<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Gênero alimentício. */
class Genero extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_generos';

    protected $fillable = ['nome', 'unidade', 'categoria', 'perecivel', 'ativo'];

    protected $attributes = ['perecivel' => false, 'ativo' => true];

    protected $casts = ['perecivel' => 'boolean', 'ativo' => 'boolean'];

    public function movimentos(): HasMany
    {
        return $this->hasMany(EstoqueMovimento::class);
    }

    public function rotulo(): string
    {
        return "{$this->nome} ({$this->unidade})";
    }
}
