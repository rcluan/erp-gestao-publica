<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

class Rota extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_rotas';

    protected $fillable = ['ano_letivo_id', 'codigo', 'nome', 'turno', 'zona', 'poder_publico', 'veiculo_id', 'motorista_id', 'km_diario', 'saida_prevista', 'itinerario', 'ativo'];

    protected $attributes = ['zona' => 'rural', 'poder_publico' => 'municipal', 'ativo' => true];

    protected $casts = ['ativo' => 'boolean', 'km_diario' => 'decimal:1'];

    public function anoLetivo(): BelongsTo
    {
        return $this->belongsTo(AnoLetivo::class);
    }

    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(Veiculo::class)->withTrashed();
    }

    public function motorista(): BelongsTo
    {
        return $this->belongsTo(Motorista::class)->withTrashed();
    }

    public function escolas(): BelongsToMany
    {
        return $this->belongsToMany(Escola::class, 'edu_rota_escola');
    }

    public function alunos(): HasMany
    {
        return $this->hasMany(RotaAluno::class);
    }

    /** Alunos transportados com matrícula ativa. */
    public function alunosAtivos(): HasMany
    {
        return $this->alunos()->whereHas('matricula', fn ($q) => $q->where('situacao', 'cursando'));
    }

    public function capacidade(): int
    {
        return (int) ($this->veiculo?->capacidade ?? 0);
    }

    public function rotulo(): string
    {
        return "{$this->codigo} — {$this->nome}";
    }
}
