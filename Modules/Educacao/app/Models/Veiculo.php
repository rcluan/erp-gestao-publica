<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

class Veiculo extends Model implements Auditable
{
    use AuditableTrait, SoftDeletes;

    protected $table = 'edu_veiculos';

    protected $fillable = ['placa', 'descricao', 'tipo', 'capacidade', 'ano_fabricacao', 'propriedade', 'empresa', 'acessivel', 'vistoria_validade', 'ativo', 'observacoes'];

    protected $attributes = ['propriedade' => 'proprio', 'acessivel' => false, 'ativo' => true];

    protected $casts = ['acessivel' => 'boolean', 'ativo' => 'boolean', 'vistoria_validade' => 'date'];

    protected function placa(): Attribute
    {
        return Attribute::set(fn ($v) => $v ? strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $v)) : null);
    }

    public function rotas(): HasMany
    {
        return $this->hasMany(Rota::class);
    }

    public function vistoriaVencida(): bool
    {
        return ! $this->vistoria_validade || $this->vistoria_validade->isPast();
    }

    public function rotulo(): string
    {
        return "{$this->placa} — {$this->descricao} ({$this->capacidade} lugares)";
    }
}
