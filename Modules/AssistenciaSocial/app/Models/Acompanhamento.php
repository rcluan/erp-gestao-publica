<?php

namespace Modules\AssistenciaSocial\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;
use Modules\AssistenciaSocial\Models\Concerns\NaUnidadeSuas;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Acompanhamento familiar (PAIF no CRAS, PAEFI no CREAS): plano com objetivos e ações pactuadas;
 * a evolução são os atendimentos de acompanhamento ligados a ele.
 */
class Acompanhamento extends Model implements Auditable
{
    use AuditableTrait, NaUnidadeSuas;

    protected $table = 'soc_acompanhamentos';

    protected $fillable = [
        'prontuario_id', 'unidade_id', 'servico', 'tecnico_id', 'inicio', 'objetivos', 'reavaliar_em', 'situacao',
        'desligado_em', 'motivo_desligamento', 'parecer_desligamento', 'user_id',
    ];

    protected $attributes = ['situacao' => 'em_andamento'];

    protected $casts = ['inicio' => 'date', 'reavaliar_em' => 'date', 'desligado_em' => 'date'];

    protected static function booted(): void
    {
        static::saving(function (Acompanhamento $a) {
            $a->user_id ??= auth()->id();
            $a->inicio ??= today();
            if ($a->situacao === 'em_andamento' && static::where('prontuario_id', $a->prontuario_id)->where('servico', $a->servico)
                ->where('situacao', 'em_andamento')->whereKeyNot($a->getKey())->exists()) {
                throw ValidationException::withMessages(['prontuario_id' => 'Esta família já está em acompanhamento neste serviço.']);
            }
        });
    }

    public function prontuario(): BelongsTo
    {
        return $this->belongsTo(Prontuario::class);
    }

    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tecnico_id');
    }

    public function acoes(): HasMany
    {
        return $this->hasMany(PlanoAcao::class);
    }

    public function evolucao(): HasMany
    {
        return $this->hasMany(Atendimento::class);
    }

    public function violacoes(): HasMany
    {
        return $this->hasMany(Violacao::class);
    }

    public function desligar(string $motivo, ?string $parecer = null, $data = null): void
    {
        $this->update(['situacao' => 'desligado', 'desligado_em' => $data ?? today(), 'motivo_desligamento' => $motivo, 'parecer_desligamento' => $parecer]);
    }

    public function reavaliacaoVencida(): bool
    {
        return $this->situacao === 'em_andamento' && $this->reavaliar_em && $this->reavaliar_em->lt(today());
    }
}
