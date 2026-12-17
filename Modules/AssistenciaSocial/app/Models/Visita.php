<?php

namespace Modules\AssistenciaSocial\Models;

use App\Models\Familia;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\AssistenciaSocial\Models\Concerns\NaUnidadeSuas;
use Modules\Frota\Models\Viagem;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Visita domiciliar agendada; ao ser realizada gera um atendimento (forma "visita domiciliar"). */
class Visita extends Model implements Auditable
{
    use AuditableTrait, NaUnidadeSuas;

    protected $table = 'soc_visitas';

    protected $fillable = ['unidade_id', 'familia_id', 'prontuario_id', 'prevista_para', 'objetivo', 'situacao', 'atendimento_id', 'viagem_id', 'motivo_nao_realizacao', 'user_id'];

    protected $attributes = ['situacao' => 'agendada'];

    protected $casts = ['prevista_para' => 'datetime'];

    protected static function booted(): void
    {
        static::saving(function (Visita $v) {
            $v->user_id ??= auth()->id();
            $v->prontuario_id = Prontuario::where('familia_id', $v->familia_id)->value('id');
        });
    }

    public function familia(): BelongsTo
    {
        return $this->belongsTo(Familia::class)->withTrashed();
    }

    public function tecnicos(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'soc_visita_tecnicos', 'visita_id', 'user_id');
    }

    public function atendimento(): BelongsTo
    {
        return $this->belongsTo(Atendimento::class);
    }

    public function viagem(): BelongsTo
    {
        return $this->belongsTo(Viagem::class);
    }
}
