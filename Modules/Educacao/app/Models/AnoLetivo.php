<?php

namespace Modules\Educacao\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Educacao\Support\Edu;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

class AnoLetivo extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_anos_letivos';

    protected $fillable = ['ano', 'inicio', 'fim', 'tipo_periodo', 'media_aprovacao', 'frequencia_minima', 'dias_letivos', 'situacao', 'pnae_valor_repassado', 'pnae_meta_agricultura_familiar', 'censo_data_referencia'];

    protected $attributes = ['tipo_periodo' => 'bimestral', 'situacao' => 'aberto', 'media_aprovacao' => 6, 'frequencia_minima' => 75, 'dias_letivos' => 200, 'pnae_meta_agricultura_familiar' => 45];

    protected $casts = [
        'inicio' => 'date', 'fim' => 'date', 'censo_data_referencia' => 'date',
        'media_aprovacao' => 'decimal:2', 'frequencia_minima' => 'decimal:2',
        'pnae_valor_repassado' => 'decimal:2', 'pnae_meta_agricultura_familiar' => 'decimal:2',
    ];

    public function periodos(): HasMany
    {
        return $this->hasMany(Periodo::class)->orderBy('numero');
    }

    public function turmas(): HasMany
    {
        return $this->hasMany(Turma::class);
    }

    public static function corrente(): ?self
    {
        return static::where('situacao', 'aberto')->orderByDesc('ano')->first()
            ?? static::orderByDesc('ano')->first();
    }

    /** Divide o ano em períodos de duração igual (o usuário pode ajustar as datas depois). */
    /** Data de referência do Censo Escolar: a informada ou a última quarta-feira de maio do ano. */
    public function dataReferenciaCenso(): Carbon
    {
        return $this->censo_data_referencia
            ?? Carbon::create($this->ano, 5, 31)->modify('last wednesday of this month')->startOfDay();
    }

    public function gerarPeriodos(): void
    {
        if ($this->periodos()->exists()) {
            return;
        }

        $qtd = Edu::QTD_PERIODOS[$this->tipo_periodo] ?? 4;
        $nome = ['bimestral' => 'bimestre', 'trimestral' => 'trimestre', 'semestral' => 'semestre'][$this->tipo_periodo] ?? 'período';
        $dias = $this->inicio->diffInDays($this->fim) + 1;

        for ($i = 0; $i < $qtd; $i++) {
            $inicio = $this->inicio->copy()->addDays((int) floor($dias * $i / $qtd));
            $fim = $i === $qtd - 1 ? $this->fim->copy() : $this->inicio->copy()->addDays((int) floor($dias * ($i + 1) / $qtd) - 1);
            $this->periodos()->create(['numero' => $i + 1, 'nome' => ($i + 1)."º {$nome}", 'inicio' => $inicio, 'fim' => $fim]);
        }
    }
}
