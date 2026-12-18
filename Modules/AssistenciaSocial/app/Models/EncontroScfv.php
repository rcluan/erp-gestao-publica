<?php

namespace Modules\AssistenciaSocial\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Encontro de um grupo do SCFV, com o tema trabalhado e a chamada. */
class EncontroScfv extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'soc_scfv_encontros';

    protected $fillable = ['grupo_id', 'data', 'tema', 'registro', 'user_id'];

    protected $casts = ['data' => 'date'];

    protected static function booted(): void
    {
        static::creating(fn (EncontroScfv $e) => $e->user_id ??= auth()->id());
    }

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(GrupoScfv::class, 'grupo_id');
    }

    public function presencas(): HasMany
    {
        return $this->hasMany(PresencaScfv::class, 'encontro_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
