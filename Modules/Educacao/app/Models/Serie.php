<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Educacao\Support\Edu;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

class Serie extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_series';

    protected $fillable = ['nome', 'etapa', 'ordem', 'idade_referencia', 'avaliacao_conceitual', 'ativo', 'etapa_censo'];

    protected $attributes = ['ativo' => true, 'avaliacao_conceitual' => false, 'ordem' => 0];

    protected $casts = ['avaliacao_conceitual' => 'boolean', 'ativo' => 'boolean'];

    public function componentes(): BelongsToMany
    {
        return $this->belongsToMany(Componente::class, 'edu_serie_componente', 'serie_id', 'componente_id')
            ->withPivot('carga_horaria_anual');
    }

    public function etapaNome(): string
    {
        return Edu::ETAPAS[$this->etapa] ?? $this->etapa;
    }
}
