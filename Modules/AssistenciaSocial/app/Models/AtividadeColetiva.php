<?php

namespace Modules\AssistenciaSocial\Models;

use App\Models\Pessoa;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\AssistenciaSocial\Models\Concerns\NaUnidadeSuas;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Atendimento coletivo: grupo/oficina com famílias, palestra, campanha. */
class AtividadeColetiva extends Model implements Auditable
{
    use AuditableTrait, NaUnidadeSuas;

    protected $table = 'soc_atividades_coletivas';

    protected $fillable = ['unidade_id', 'user_id', 'data', 'tipo', 'servico', 'tema', 'participantes_sem_cadastro', 'registro'];

    protected $attributes = ['participantes_sem_cadastro' => 0];

    protected $casts = ['data' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (AtividadeColetiva $a) => $a->user_id ??= auth()->id());
    }

    public function participantes(): BelongsToMany
    {
        return $this->belongsToMany(Pessoa::class, 'soc_atividade_participantes', 'atividade_id', 'pessoa_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function totalParticipantes(): int
    {
        return $this->participantes()->count() + $this->participantes_sem_cadastro;
    }
}
