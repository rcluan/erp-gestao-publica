<?php

namespace Modules\Educacao\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Profissional atribuído à turma, com a função exercida (docente, auxiliar, intérprete...).
 * Docente: componente_id nulo = regente/polivalente (todas as aulas da turma).
 */
class ProfessorTurma extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_professor_turma';

    protected $fillable = ['turma_id', 'profissional_id', 'componente_id', 'funcao', 'situacao_funcional'];

    protected $attributes = ['funcao' => 'docente'];

    public function turma(): BelongsTo
    {
        return $this->belongsTo(Turma::class);
    }

    public function profissional(): BelongsTo
    {
        return $this->belongsTo(Profissional::class)->withTrashed();
    }

    public function componente(): BelongsTo
    {
        return $this->belongsTo(Componente::class);
    }

    /** Atribuições de docência do usuário logado (via profissional vinculado ao login). */
    public function scopeDocenciaDo(Builder $query, User $user): Builder
    {
        return $query->where('funcao', 'docente')
            ->whereIn('profissional_id', Profissional::where('user_id', $user->id)->select('id'));
    }
}
