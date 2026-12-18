<?php

namespace Modules\AssistenciaSocial\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PresencaScfv extends Model
{
    protected $table = 'soc_scfv_presencas';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = ['encontro_id', 'inscricao_id', 'presente'];

    protected $casts = ['presente' => 'boolean'];

    public function encontro(): BelongsTo
    {
        return $this->belongsTo(EncontroScfv::class, 'encontro_id');
    }

    public function inscricao(): BelongsTo
    {
        return $this->belongsTo(InscricaoScfv::class, 'inscricao_id');
    }
}
