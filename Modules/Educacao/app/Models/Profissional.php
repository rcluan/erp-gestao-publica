<?php

namespace Modules\Educacao\Models;

use App\Models\Pessoa;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Profissional escolar (docente, gestor, auxiliar, intérprete...): papel de uma pessoa do
 * cadastro único. O login (user_id) é opcional — quem não usa o sistema também é declarado no Censo.
 */
class Profissional extends Model implements Auditable
{
    use AuditableTrait, SoftDeletes;

    protected $table = 'edu_profissionais';

    protected $fillable = ['pessoa_id', 'user_id', 'codigo_inep', 'escolaridade', 'formacao_continuada', 'ativo'];

    protected $attributes = ['ativo' => true];

    protected $casts = ['ativo' => 'boolean', 'formacao_continuada' => 'array'];

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class)->withTrashed();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function formacoes(): HasMany
    {
        return $this->hasMany(ProfissionalFormacao::class);
    }

    public function turmas(): HasMany
    {
        return $this->hasMany(ProfessorTurma::class);
    }

    public function gestoes(): HasMany
    {
        return $this->hasMany(GestorEscolar::class);
    }

    public function nome(): string
    {
        return $this->pessoa?->nomeExibicao() ?? '—';
    }

    /** Profissional do usuário logado (para o diário de classe). */
    public static function doUsuario(?User $user): ?self
    {
        return $user ? static::where('user_id', $user->id)->first() : null;
    }
}
