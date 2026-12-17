<?php

namespace Modules\AssistenciaSocial\Models;

use App\Models\Pessoa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Situação de um membro da família no Prontuário SUAS (escolaridade, trabalho, renda, benefícios, saúde). */
class ProntuarioMembro extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'soc_prontuario_membros';

    protected $fillable = ['prontuario_id', 'pessoa_id', 'sabe_ler', 'frequenta_escola', 'escolaridade', 'trabalho', 'ocupacao', 'renda', 'beneficios', 'gestante', 'doenca_grave', 'ativo'];

    protected $attributes = ['ativo' => true, 'gestante' => false, 'doenca_grave' => false];

    protected $casts = [
        'sabe_ler' => 'boolean', 'frequenta_escola' => 'boolean', 'gestante' => 'boolean', 'doenca_grave' => 'boolean', 'ativo' => 'boolean',
        'beneficios' => 'array', 'renda' => 'decimal:2',
    ];

    public function prontuario(): BelongsTo
    {
        return $this->belongsTo(Prontuario::class);
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class)->withTrashed();
    }
}
