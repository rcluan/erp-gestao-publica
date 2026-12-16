<?php

namespace Modules\Educacao\Models;

use App\Models\Pessoa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Aluno: papel escolar de uma pessoa do cadastro único (dados pessoais ficam em Pessoa). */
class Aluno extends Model implements Auditable
{
    use AuditableTrait, SoftDeletes;

    protected $table = 'edu_alunos';

    protected $fillable = [
        'pessoa_id', 'codigo_inep', 'responsavel_id', 'responsavel_parentesco',
        'necessita_atendimento_especializado', 'tipo_deficiencia', 'beneficiario_bolsa_familia',
        'restricoes_alimentares', 'observacoes',
    ];

    protected $attributes = ['necessita_atendimento_especializado' => false, 'beneficiario_bolsa_familia' => false];

    protected $casts = [
        'necessita_atendimento_especializado' => 'boolean',
        'beneficiario_bolsa_familia' => 'boolean',
    ];

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class);
    }

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'responsavel_id');
    }

    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class)->latest('data_matricula');
    }

    public function matriculaAtual(): HasOne
    {
        return $this->hasOne(Matricula::class)->where('situacao', 'cursando')->latestOfMany('data_matricula');
    }

    public function nome(): string
    {
        return $this->pessoa?->nomeExibicao() ?? "Aluno #{$this->id}";
    }

    /** Busca por nome (civil/social), CPF, NIS, INEP ou código de matrícula. */
    public function scopeBuscar($query, string $termo)
    {
        $t = trim($termo);
        $digitos = preg_replace('/\D/', '', $t);

        return $query->where(fn ($q) => $q
            ->whereHas('pessoa', fn ($p) => $p->where('nome', 'ilike', "%{$t}%")->orWhere('nome_social', 'ilike', "%{$t}%")
                ->when(strlen($digitos) >= 6, fn ($p) => $p->orWhereRaw("regexp_replace(coalesce(cpf,''), '\\D', '', 'g') like ?", ["%{$digitos}%"])->orWhere('nis', 'like', "%{$digitos}%")))
            ->orWhere('codigo_inep', 'like', "%{$t}%")
            ->orWhereHas('matriculas', fn ($m) => $m->where('codigo', $t)));
    }
}
