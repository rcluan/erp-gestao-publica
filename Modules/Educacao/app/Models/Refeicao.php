<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Refeições servidas por escola, dia e tipo de refeição. */
class Refeicao extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_refeicoes';

    protected $fillable = ['escola_id', 'data', 'refeicao', 'quantidade', 'observacao', 'user_id'];

    protected $casts = ['data' => 'date'];

    public function escola(): BelongsTo
    {
        return $this->belongsTo(Escola::class);
    }
}
