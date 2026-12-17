<?php

namespace Modules\Educacao\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

class Turma extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_turmas';

    protected $fillable = ['escola_id', 'ano_letivo_id', 'serie_id', 'nome', 'turno', 'vagas', 'sala', 'codigo_inep', 'ativo', 'tipo_atendimento', 'mediacao', 'horario_inicio', 'horario_fim', 'dias_semana', 'etapa_censo'];

    protected $attributes = ['ativo' => true, 'vagas' => 30, 'tipo_atendimento' => 'escolarizacao', 'mediacao' => 'presencial'];

    protected $casts = ['ativo' => 'boolean', 'dias_semana' => 'array'];

    public function escola(): BelongsTo
    {
        return $this->belongsTo(Escola::class);
    }

    public function anoLetivo(): BelongsTo
    {
        return $this->belongsTo(AnoLetivo::class);
    }

    public function serie(): BelongsTo
    {
        return $this->belongsTo(Serie::class);
    }

    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class);
    }

    public function matriculasAtivas(): HasMany
    {
        return $this->matriculas()->where('situacao', 'cursando');
    }

    public function professores(): HasMany
    {
        return $this->hasMany(ProfessorTurma::class);
    }

    /** Etapa do Censo: a da turma (ex.: multietapa) ou, se vazia, a da série. */
    public function etapaCenso(): ?string
    {
        return $this->etapa_censo ?: $this->serie?->etapa_censo;
    }

    public function aulas(): HasMany
    {
        return $this->hasMany(Aula::class);
    }

    /** Componentes da série; para professor sem regência, só os que ele leciona. */
    public function componentesPara(?User $user): Collection
    {
        $todos = $this->serie->componentes()->orderBy('nome')->get();

        if (! $user || $user->can('edu.diario.todas') || $this->professores()->docenciaDo($user)->whereNull('componente_id')->exists()) {
            return $todos;
        }

        $meus = $this->professores()->docenciaDo($user)->pluck('componente_id');

        return $todos->whereIn('id', $meus)->values();
    }

    /** Turmas em que o usuário pode lançar diário. */
    public function scopeDoDiario($query, User $user)
    {
        if ($user->can('edu.diario.todas')) {
            return $query->visiveisPara($user);
        }

        return $query->whereIn('id', ProfessorTurma::docenciaDo($user)->select('turma_id'));
    }

    public function vagasDisponiveis(): int
    {
        return max(0, $this->vagas - $this->matriculasAtivas()->count());
    }

    public function rotulo(): string
    {
        return "{$this->nome} — {$this->escola?->nome} ({$this->anoLetivo?->ano})";
    }

    public function scopeVisiveisPara($query, ?User $user)
    {
        return $query->whereIn('escola_id', Escola::query()->visiveisPara($user)->select('id'));
    }
}
