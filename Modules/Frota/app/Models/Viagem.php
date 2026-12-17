<?php

namespace Modules\Frota\Models;

use App\Models\Unidade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Deslocamento pontual (agendado): TFD, reunião na capital, entrega de benefícios... */
class Viagem extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'frota_viagens';

    protected $fillable = ['finalidade', 'unidade_id', 'motivo', 'origem', 'destino', 'saida_em', 'retorno_previsto_em', 'veiculo_id', 'motorista_id', 'passageiros', 'situacao', 'km_saida', 'km_retorno', 'observacoes'];

    protected $attributes = ['situacao' => 'agendada'];

    protected $casts = ['saida_em' => 'datetime', 'retorno_previsto_em' => 'datetime'];

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(Veiculo::class)->withTrashed();
    }

    public function motorista(): BelongsTo
    {
        return $this->belongsTo(Motorista::class)->withTrashed();
    }

    public function kmRodados(): ?int
    {
        return $this->km_saida !== null && $this->km_retorno !== null ? $this->km_retorno - $this->km_saida : null;
    }
}
