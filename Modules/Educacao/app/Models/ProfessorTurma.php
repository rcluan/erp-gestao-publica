<?php

namespace Modules\Educacao\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Atribuição de professor a turma (por componente ou regente quando componente_id é nulo). */
class ProfessorTurma extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_professor_turma';

    protected $fillable = ['turma_id', 'user_id', 'componente_id'];

    public function turma(): BelongsTo
    {
        return $this->belongsTo(Turma::class);
    }

    public function professor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function componente(): BelongsTo
    {
        return $this->belongsTo(Componente::class);
    }
}
