<?php

namespace Modules\AssistenciaSocial\Models;

use App\Models\Pessoa;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\AssistenciaSocial\Models\Concerns\NaUnidadeSuas;
use Modules\AssistenciaSocial\Support\Suas;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Atendimento individual/familiar. O relato é sigiloso: cifrado no banco e fora da trilha de auditoria. */
class Atendimento extends Model implements Auditable
{
    use AuditableTrait, NaUnidadeSuas;

    protected $table = 'soc_atendimentos';

    protected $fillable = ['unidade_id', 'pessoa_id', 'familia_id', 'prontuario_id', 'acompanhamento_id', 'user_id', 'data', 'tipo', 'forma', 'servico', 'demandas', 'descricao'];

    protected $casts = ['data' => 'datetime', 'demandas' => 'array', 'descricao' => 'encrypted'];

    /** O relato não vai para a tabela de auditoria (ficaria em texto puro). */
    protected $auditExclude = ['descricao'];

    protected static function booted(): void
    {
        static::saving(function (Atendimento $a) {
            $a->user_id ??= auth()->id();
            $a->data ??= now();
            if ($a->isDirty('pessoa_id') || ! $a->familia_id) {
                $a->familia_id = Pessoa::withTrashed()->find($a->pessoa_id)?->familia_id;
            }
            $a->prontuario_id = $a->familia_id ? Prontuario::where('familia_id', $a->familia_id)->value('id') : null;
            // Atendimento de acompanhamento entra na evolução do plano em andamento na unidade
            if ($a->tipo === 'acompanhamento' && ! $a->acompanhamento_id && $a->prontuario_id) {
                $a->acompanhamento_id = Acompanhamento::where('prontuario_id', $a->prontuario_id)->where('unidade_id', $a->unidade_id)
                    ->where('situacao', 'em_andamento')->value('id');
            }
        });
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class)->withTrashed();
    }

    public function prontuario(): BelongsTo
    {
        return $this->belongsTo(Prontuario::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function acompanhamento(): BelongsTo
    {
        return $this->belongsTo(Acompanhamento::class);
    }

    public function encaminhamentos(): HasMany
    {
        return $this->hasMany(Encaminhamento::class);
    }

    public function visita(): HasOne
    {
        return $this->hasOne(Visita::class);
    }

    /**
     * Quem lê o relato: equipe técnica (social.prontuario.visualizar) da mesma unidade ou com acesso à rede,
     * e sempre o(a) autor(a).
     */
    public function relatoVisivelPara(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->user_id === $user->id
            || ($user->can('social.prontuario.visualizar') && (Suas::veTodaRede($user) || in_array($this->unidade_id, Suas::unidadesDo($user))));
    }
}
