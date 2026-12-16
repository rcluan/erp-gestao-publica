<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

class Nota extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_notas';

    protected $fillable = ['matricula_id', 'componente_id', 'periodo_id', 'nota', 'parecer', 'user_id'];

    protected $casts = ['nota' => 'decimal:2'];

    public function matricula(): BelongsTo
    {
        return $this->belongsTo(Matricula::class);
    }

    public function componente(): BelongsTo
    {
        return $this->belongsTo(Componente::class);
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class);
    }
}
