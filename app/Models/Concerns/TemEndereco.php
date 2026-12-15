<?php

namespace App\Models\Concerns;

use App\Models\Endereco;
use Illuminate\Database\Eloquent\Relations\MorphOne;

trait TemEndereco
{
    public function endereco(): MorphOne
    {
        return $this->morphOne(Endereco::class, 'enderecavel');
    }
}
