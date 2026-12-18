<?php

namespace Modules\AssistenciaSocial\Models;

use App\Models\Pessoa;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\AssistenciaSocial\Models\Concerns\NaUnidadeSuas;
use Modules\AssistenciaSocial\Support\Suas;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Situação de violação de direitos identificada/notificada (base do PAEFI e do RMA do CREAS). */
class Violacao extends Model implements Auditable
{
    use AuditableTrait, NaUnidadeSuas;

    protected $table = 'soc_violacoes';

    protected $fillable = ['unidade_id', 'pessoa_id', 'familia_id', 'tipos', 'data_conhecimento', 'origem', 'vinculo_autor', 'descricao', 'situacao', 'encerrada_em', 'acompanhamento_id', 'user_id'];

    protected $attributes = ['situacao' => 'ativa'];

    protected $casts = ['tipos' => 'array', 'data_conhecimento' => 'date', 'encerrada_em' => 'date', 'descricao' => 'encrypted'];

    protected $auditExclude = ['descricao'];

    protected static function booted(): void
    {
        static::saving(function (Violacao $v) {
            $v->user_id ??= auth()->id();
            $v->familia_id = Pessoa::withTrashed()->find($v->pessoa_id)?->familia_id;
        });
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class)->withTrashed();
    }

    public function acompanhamento(): BelongsTo
    {
        return $this->belongsTo(Acompanhamento::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Mesmo critério do relato de atendimento: equipe técnica da unidade (ou rede) e o(a) autor(a). */
    public function relatoVisivelPara(?User $user): bool
    {
        return $user && ($this->user_id === $user->id
            || ($user->can('social.prontuario.visualizar') && (Suas::veTodaRede($user) || in_array($this->unidade_id, Suas::unidadesDo($user)))));
    }
}
