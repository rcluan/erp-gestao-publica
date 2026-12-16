<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Condutor do transporte escolar (CTB art. 138: 21+ anos, categoria D, curso especializado). */
class Motorista extends Model implements Auditable
{
    use AuditableTrait, SoftDeletes;

    protected $table = 'edu_motoristas';

    protected $fillable = ['nome', 'cpf', 'telefone', 'cnh_numero', 'cnh_categoria', 'cnh_validade', 'curso_validade', 'ativo'];

    protected $attributes = ['ativo' => true];

    protected $casts = ['ativo' => 'boolean', 'cnh_validade' => 'date', 'curso_validade' => 'date'];

    public function rotas(): HasMany
    {
        return $this->hasMany(Rota::class);
    }

    /** @return array<int, string> pendências documentais */
    public function pendencias(): array
    {
        return array_values(array_filter([
            ! in_array($this->cnh_categoria, ['D', 'E'], true) ? 'CNH sem categoria D ou E' : null,
            ! $this->cnh_validade || $this->cnh_validade->isPast() ? 'CNH vencida ou não informada' : null,
            ! $this->curso_validade || $this->curso_validade->isPast() ? 'Curso de transporte escolar vencido ou não informado' : null,
        ]));
    }
}
