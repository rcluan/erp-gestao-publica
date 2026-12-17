<?php

namespace Modules\AssistenciaSocial\Models\Concerns;

use App\Models\Unidade;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\AssistenciaSocial\Support\Suas;

/** Registro pertencente a uma unidade socioassistencial; visível só às equipes da unidade (ou a quem vê a rede toda). */
trait NaUnidadeSuas
{
    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class)->withTrashed();
    }

    public function scopeVisiveisPara($query, ?User $user)
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        return Suas::veTodaRede($user) ? $query : $query->whereIn($this->qualifyColumn('unidade_id'), Suas::unidadesDo($user));
    }

    public function visivelPara(?User $user): bool
    {
        return $user && (Suas::veTodaRede($user) || in_array($this->unidade_id, Suas::unidadesDo($user)));
    }
}
