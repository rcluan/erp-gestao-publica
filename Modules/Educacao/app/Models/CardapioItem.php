<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CardapioItem extends Model
{
    protected $table = 'edu_cardapio_itens';

    public $timestamps = false;

    protected $fillable = ['cardapio_id', 'dia_semana', 'refeicao', 'preparacao'];

    public function cardapio(): BelongsTo
    {
        return $this->belongsTo(Cardapio::class);
    }
}
