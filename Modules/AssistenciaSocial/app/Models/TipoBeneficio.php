<?php

namespace Modules\AssistenciaSocial\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\AssistenciaSocial\Support\Beneficios;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Tipo de benefício eventual instituído pela lei municipal: modalidade, forma, valor máximo e limite por família. */
class TipoBeneficio extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'soc_beneficio_tipos';

    protected $fillable = [
        'nome', 'modalidade', 'forma', 'descricao', 'base_legal', 'valor_maximo', 'limite_por_familia',
        'periodo_meses', 'documentos_exigidos', 'ativo',
    ];

    protected $attributes = ['ativo' => true, 'periodo_meses' => 12];

    protected $casts = ['valor_maximo' => 'decimal:2', 'ativo' => 'boolean'];

    public function beneficios(): HasMany
    {
        return $this->hasMany(Beneficio::class, 'tipo_id');
    }

    public function pecuniario(): bool
    {
        return $this->forma === 'pecuniario';
    }

    public function modalidadeRotulo(): string
    {
        return Beneficios::MODALIDADES[$this->modalidade] ?? $this->modalidade;
    }

    /** Resumo das regras do tipo para exibir no formulário. */
    public function regras(): string
    {
        $r = [];
        if ($this->valor_maximo !== null) {
            $r[] = 'valor máximo '.Beneficios::moeda((float) $this->valor_maximo);
        }
        if ($this->limite_por_familia) {
            $r[] = "até {$this->limite_por_familia} por família a cada {$this->periodo_meses} meses";
        }

        return $r ? ucfirst(implode(' · ', $r)).'.' : 'Sem valor máximo nem limite por família cadastrados.';
    }
}
