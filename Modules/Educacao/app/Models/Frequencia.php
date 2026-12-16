<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Frequencia extends Model
{
    protected $table = 'edu_frequencias';

    public $timestamps = false;

    protected $fillable = ['aula_id', 'matricula_id', 'presente', 'justificada'];

    protected $attributes = ['presente' => true, 'justificada' => false];

    protected $casts = ['presente' => 'boolean', 'justificada' => 'boolean'];

    public function aula(): BelongsTo
    {
        return $this->belongsTo(Aula::class);
    }

    public function matricula(): BelongsTo
    {
        return $this->belongsTo(Matricula::class);
    }
}
