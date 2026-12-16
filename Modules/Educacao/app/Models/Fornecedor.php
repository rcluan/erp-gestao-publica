<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

class Fornecedor extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_fornecedores';

    protected $fillable = ['nome', 'documento', 'agricultura_familiar', 'caf', 'telefone', 'ativo'];

    protected $attributes = ['agricultura_familiar' => false, 'ativo' => true];

    protected $casts = ['agricultura_familiar' => 'boolean', 'ativo' => 'boolean'];
}
