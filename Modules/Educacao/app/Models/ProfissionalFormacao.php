<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Curso superior ou pós-graduação concluído pelo profissional. */
class ProfissionalFormacao extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_profissional_formacoes';

    protected $fillable = ['profissional_id', 'nivel', 'curso', 'codigo_curso', 'licenciatura', 'instituicao', 'codigo_ies', 'ano_conclusao'];

    protected $attributes = ['licenciatura' => false];

    protected $casts = ['licenciatura' => 'boolean'];

    public function profissional(): BelongsTo
    {
        return $this->belongsTo(Profissional::class);
    }
}
