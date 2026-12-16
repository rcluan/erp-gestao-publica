<?php

namespace Modules\Educacao\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

class Cardapio extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_cardapios';

    protected $fillable = ['nome', 'publico', 'inicio', 'fim', 'nutricionista_id', 'observacoes'];

    protected $casts = ['inicio' => 'date', 'fim' => 'date'];

    public function itens(): HasMany
    {
        return $this->hasMany(CardapioItem::class)->orderBy('dia_semana');
    }

    public function nutricionista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nutricionista_id');
    }
}
