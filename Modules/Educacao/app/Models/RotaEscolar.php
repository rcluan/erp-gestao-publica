<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Dados escolares da rota (extensão 1:1 de frota_rotas). */
class RotaEscolar extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_rotas';

    protected $primaryKey = 'rota_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['rota_id', 'ano_letivo_id', 'zona', 'poder_publico'];

    protected $attributes = ['zona' => 'rural', 'poder_publico' => 'municipal'];

    public function rota(): BelongsTo
    {
        return $this->belongsTo(Rota::class);
    }

    public function anoLetivo(): BelongsTo
    {
        return $this->belongsTo(AnoLetivo::class);
    }
}
