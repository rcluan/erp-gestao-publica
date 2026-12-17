<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Gestor(a) da escola no ano letivo (diretor ou outro cargo de gestão). */
class GestorEscolar extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_escola_gestores';

    protected $fillable = ['escola_id', 'ano_letivo_id', 'profissional_id', 'cargo', 'criterio_acesso', 'situacao_funcional'];

    protected $attributes = ['cargo' => 'diretor'];

    public function escola(): BelongsTo
    {
        return $this->belongsTo(Escola::class);
    }

    public function anoLetivo(): BelongsTo
    {
        return $this->belongsTo(AnoLetivo::class);
    }

    public function profissional(): BelongsTo
    {
        return $this->belongsTo(Profissional::class)->withTrashed();
    }
}
