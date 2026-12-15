<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

class Endereco extends Model implements Auditable
{
    use AuditableTrait;

    protected $fillable = [
        'cep', 'logradouro', 'numero', 'complemento', 'bairro',
        'municipio', 'municipio_ibge', 'uf', 'zona', 'referencia',
    ];

    public const ZONAS = ['urbana' => 'Urbana', 'rural' => 'Rural'];

    public function enderecavel(): MorphTo
    {
        return $this->morphTo();
    }

    public function resumo(): string
    {
        return collect([
            trim("{$this->logradouro}, {$this->numero}", ', '),
            $this->bairro,
            trim("{$this->municipio}/{$this->uf}", '/'),
        ])->filter()->implode(' - ');
    }
}
