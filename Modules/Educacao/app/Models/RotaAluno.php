<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

class RotaAluno extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_rota_alunos';

    protected $fillable = ['rota_id', 'matricula_id', 'ponto_embarque'];

    public function rota(): BelongsTo
    {
        return $this->belongsTo(Rota::class);
    }

    public function matricula(): BelongsTo
    {
        return $this->belongsTo(Matricula::class);
    }
}
