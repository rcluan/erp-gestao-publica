<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Componente curricular (disciplina). */
class Componente extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_componentes';

    protected $fillable = ['nome', 'sigla', 'area', 'disciplina_censo'];

    public function series(): BelongsToMany
    {
        return $this->belongsToMany(Serie::class, 'edu_serie_componente', 'componente_id', 'serie_id');
    }
}
