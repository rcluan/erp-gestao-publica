<?php

namespace Modules\AssistenciaSocial\Models;

use App\Models\Pessoa;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\AssistenciaSocial\Models\Concerns\NaUnidadeSuas;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Medida socioeducativa em meio aberto (LA/PSC) acompanhada pelo CREAS. */
class MedidaSocioeducativa extends Model implements Auditable
{
    use AuditableTrait, NaUnidadeSuas;

    /** Prazo legal para elaborar o PIA após o início (Lei 12.594/2012, art. 56). */
    public const DIAS_PIA = 15;

    protected $table = 'soc_medidas_socioeducativas';

    protected $fillable = [
        'unidade_id', 'pessoa_id', 'familia_id', 'tecnico_id', 'tipo', 'processo', 'orgao_determinante', 'determinada_em', 'inicio',
        'prazo_meses', 'horas_semanais', 'local_psc', 'pia_em', 'situacao', 'encerrada_em', 'motivo_encerramento', 'user_id',
    ];

    protected $attributes = ['situacao' => 'aguardando'];

    protected $casts = ['determinada_em' => 'date', 'inicio' => 'date', 'pia_em' => 'date', 'encerrada_em' => 'date'];

    protected static function booted(): void
    {
        static::saving(function (MedidaSocioeducativa $m) {
            $m->user_id ??= auth()->id();
            $m->familia_id = Pessoa::withTrashed()->find($m->pessoa_id)?->familia_id;
            if ($m->inicio && $m->situacao === 'aguardando') {
                $m->situacao = 'em_cumprimento';
            }
        });
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class)->withTrashed();
    }

    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tecnico_id');
    }

    public function terminoPrevisto(): ?Carbon
    {
        return $this->inicio?->copy()->addMonths($this->prazo_meses);
    }

    /** Em cumprimento há mais de 15 dias sem PIA. */
    public function piaAtrasado(): bool
    {
        return $this->situacao === 'em_cumprimento' && ! $this->pia_em && $this->inicio && $this->inicio->copy()->addDays(self::DIAS_PIA)->lt(today());
    }
}
