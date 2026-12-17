<?php

namespace Modules\AssistenciaSocial\Models;

use App\Models\Pessoa;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\AssistenciaSocial\Models\Concerns\NaUnidadeSuas;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Encaminhamento para a rede, com controle de retorno (contrarreferência). */
class Encaminhamento extends Model implements Auditable
{
    use AuditableTrait, NaUnidadeSuas;

    protected $table = 'soc_encaminhamentos';

    protected $fillable = [
        'unidade_id', 'atendimento_id', 'pessoa_id', 'familia_id', 'user_id', 'data', 'area', 'unidade_destino_id', 'destino',
        'motivo', 'prazo_retorno', 'situacao', 'retorno_em', 'retorno',
    ];

    protected $attributes = ['situacao' => 'aguardando'];

    protected $casts = ['data' => 'date', 'prazo_retorno' => 'date', 'retorno_em' => 'date'];

    protected static function booted(): void
    {
        static::saving(function (Encaminhamento $e) {
            // Encaminhamento feito dentro de um atendimento herda pessoa, unidade e data dele
            if ($e->atendimento_id && ($atendimento = Atendimento::find($e->atendimento_id))) {
                $e->pessoa_id ??= $atendimento->pessoa_id;
                $e->unidade_id ??= $atendimento->unidade_id;
                $e->data ??= $atendimento->data->toDateString();
                $e->user_id ??= $atendimento->user_id;
            }
            $e->user_id ??= auth()->id();
            $e->data ??= today();
            $e->familia_id = Pessoa::withTrashed()->find($e->pessoa_id)?->familia_id;
            if ($e->unidade_destino_id && blank($e->destino)) {
                $e->destino = Unidade::find($e->unidade_destino_id)?->nome;
            }
        });
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class)->withTrashed();
    }

    public function atendimento(): BelongsTo
    {
        return $this->belongsTo(Atendimento::class);
    }

    public function unidadeDestino(): BelongsTo
    {
        return $this->belongsTo(Unidade::class, 'unidade_destino_id')->withTrashed();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function atrasado(): bool
    {
        return $this->situacao === 'aguardando' && $this->prazo_retorno && $this->prazo_retorno->lt(today());
    }
}
