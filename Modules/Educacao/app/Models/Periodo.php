<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Periodo extends Model
{
    protected $table = 'edu_periodos';

    public $timestamps = false;

    protected $fillable = ['ano_letivo_id', 'numero', 'nome', 'inicio', 'fim'];

    protected $casts = ['inicio' => 'date', 'fim' => 'date'];

    public function anoLetivo(): BelongsTo
    {
        return $this->belongsTo(AnoLetivo::class);
    }
}
