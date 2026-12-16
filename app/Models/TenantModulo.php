<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class TenantModulo extends Model
{
    use CentralConnection;

    protected $table = 'tenant_modulos';

    protected $fillable = ['tenant_id', 'modulo', 'recursos', 'ativo', 'valido_ate'];

    protected $casts = [
        'ativo' => 'boolean',
        'valido_ate' => 'date',
        'recursos' => 'array',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
