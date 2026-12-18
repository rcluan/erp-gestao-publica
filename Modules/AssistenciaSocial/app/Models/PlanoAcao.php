<?php

namespace Modules\AssistenciaSocial\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Ação pactuada no plano de acompanhamento familiar. */
class PlanoAcao extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'soc_plano_acoes';

    protected $fillable = ['acompanhamento_id', 'descricao', 'responsavel', 'prazo', 'situacao', 'observacao'];

    protected $attributes = ['situacao' => 'pendente', 'responsavel' => 'familia'];

    protected $casts = ['prazo' => 'date'];

    public function acompanhamento(): BelongsTo
    {
        return $this->belongsTo(Acompanhamento::class);
    }
}
