<?php

namespace Modules\Educacao\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Movimento de estoque de gêneros (quantidade com sinal: + entra no local, − sai). */
class EstoqueMovimento extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_estoque_movimentos';

    protected $fillable = ['escola_id', 'genero_id', 'tipo', 'quantidade', 'data', 'valor_total', 'fonte', 'fornecedor_id', 'documento', 'validade', 'transferencia', 'observacao', 'user_id'];

    protected $casts = ['data' => 'date', 'validade' => 'date', 'quantidade' => 'decimal:3', 'valor_total' => 'decimal:2'];

    public function escola(): BelongsTo
    {
        return $this->belongsTo(Escola::class);
    }

    public function genero(): BelongsTo
    {
        return $this->belongsTo(Genero::class);
    }

    public function fornecedor(): BelongsTo
    {
        return $this->belongsTo(Fornecedor::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function local(): string
    {
        return $this->escola?->nome ?? 'Almoxarifado central';
    }
}
