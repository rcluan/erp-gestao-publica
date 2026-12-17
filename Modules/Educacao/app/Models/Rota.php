<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Frota\Models\Rota as RotaDaFrota;

/**
 * Rota escolar: rota da frota com finalidade "escolar" + extensão edu_rotas (ano letivo,
 * zona, poder público) + escolas atendidas e alunos. Crie com TransporteEscolar::criarRota().
 */
class Rota extends RotaDaFrota
{
    public const FINALIDADE = 'escolar';

    protected static function booted(): void
    {
        static::addGlobalScope('escolar', fn (Builder $query) => $query->where('frota_rotas.finalidade', self::FINALIDADE));
        static::creating(fn (Rota $rota) => $rota->finalidade = self::FINALIDADE);
    }

    public function escolar(): HasOne
    {
        return $this->hasOne(RotaEscolar::class, 'rota_id');
    }

    public function escolas(): BelongsToMany
    {
        return $this->belongsToMany(Escola::class, 'edu_rota_escola', 'rota_id');
    }

    public function alunos(): HasMany
    {
        return $this->hasMany(RotaAluno::class, 'rota_id');
    }

    /** Alunos transportados com matrícula ativa. */
    public function alunosAtivos(): HasMany
    {
        return $this->alunos()->whereHas('matricula', fn ($q) => $q->where('situacao', 'cursando'));
    }

    public function scopeDoAno(Builder $query, AnoLetivo|int|null $ano): Builder
    {
        $id = $ano instanceof AnoLetivo ? $ano->id : $ano;

        return $query->whereHas('escolar', fn ($q) => $q->where('ano_letivo_id', $id));
    }

    public function anoLetivoId(): ?int
    {
        return $this->escolar?->ano_letivo_id;
    }
}
