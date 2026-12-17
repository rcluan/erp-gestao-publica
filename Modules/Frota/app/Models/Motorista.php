<?php

namespace Modules\Frota\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Condutor da frota. Transporte escolar tem exigências extras (CTB art. 138: categoria D e curso especializado). */
class Motorista extends Model implements Auditable
{
    use AuditableTrait, SoftDeletes;

    protected $table = 'frota_motoristas';

    protected $fillable = ['nome', 'cpf', 'telefone', 'vinculo', 'cnh_numero', 'cnh_categoria', 'cnh_validade', 'curso_escolar_validade', 'ativo'];

    protected $attributes = ['vinculo' => 'servidor', 'ativo' => true];

    protected $casts = ['ativo' => 'boolean', 'cnh_validade' => 'date', 'curso_escolar_validade' => 'date'];

    public function rotas(): HasMany
    {
        return $this->hasMany(Rota::class);
    }

    public function viagens(): HasMany
    {
        return $this->hasMany(Viagem::class);
    }

    /**
     * Pendências documentais. Com $transporteEscolar, inclui as exigências do CTB art. 138.
     *
     * @return list<string>
     */
    public function pendencias(bool $transporteEscolar = false): array
    {
        return array_values(array_filter([
            ! $this->cnh_validade || $this->cnh_validade->isPast() ? 'CNH vencida ou não informada' : null,
            $transporteEscolar && ! in_array($this->cnh_categoria, ['D', 'E'], true) ? 'CNH sem categoria D ou E' : null,
            $transporteEscolar && (! $this->curso_escolar_validade || $this->curso_escolar_validade->isPast()) ? 'Curso de transporte escolar vencido ou não informado' : null,
        ]));
    }
}
