<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Unidade organizacional do órgão (secretaria, departamento, CRAS, escola, UBS...). */
class Unidade extends Model implements Auditable
{
    use AuditableTrait, SoftDeletes;

    public const TIPOS = [
        'secretaria' => 'Secretaria',
        'departamento' => 'Departamento / Setor',
        'cras' => 'CRAS',
        'creas' => 'CREAS',
        'centro_pop' => 'Centro POP',
        'escola' => 'Escola',
        'ubs' => 'Unidade de Saúde',
        'outro' => 'Outro',
    ];

    protected $fillable = ['parent_id', 'nome', 'sigla', 'tipo', 'cnpj', 'codigo_externo', 'ativo'];

    protected $casts = ['ativo' => 'boolean'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function filhas(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
