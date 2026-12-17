<?php

namespace Modules\Frota\Models;

use App\Models\Unidade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Frota\Support\Finalidades;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Itinerário recorrente (todo dia/semana) com veículo e condutor. Módulos estendem por finalidade. */
class Rota extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'frota_rotas';

    protected $fillable = ['finalidade', 'codigo', 'nome', 'unidade_id', 'turno', 'dias_semana', 'veiculo_id', 'motorista_id', 'km_diario', 'saida_prevista', 'itinerario', 'ativo'];

    protected $attributes = ['ativo' => true];

    protected $casts = ['ativo' => 'boolean', 'km_diario' => 'decimal:1', 'dias_semana' => 'array'];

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

    public function capacidade(): int
    {
        return (int) ($this->veiculo?->capacidade ?? 0);
    }

    public function rotulo(): string
    {
        return "{$this->codigo} — {$this->nome}";
    }

    /** Rota de finalidade gerenciada por outro módulo (não editável na tela geral da frota). */
    public function gerenciadaPorModulo(): bool
    {
        return Finalidades::resourceDe($this->finalidade) !== null;
    }
}
