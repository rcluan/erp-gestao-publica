<?php

namespace Modules\Educacao\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

class Aula extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_aulas';

    protected $fillable = ['turma_id', 'componente_id', 'user_id', 'data', 'quantidade', 'conteudo', 'observacoes'];

    protected $attributes = ['quantidade' => 1];

    protected $casts = ['data' => 'date'];

    public function turma(): BelongsTo
    {
        return $this->belongsTo(Turma::class);
    }

    public function componente(): BelongsTo
    {
        return $this->belongsTo(Componente::class);
    }

    public function professor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function frequencias(): HasMany
    {
        return $this->hasMany(Frequencia::class);
    }
}
