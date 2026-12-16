<?php

namespace Modules\Educacao\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Educacao\Support\Edu;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

class Matricula extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'edu_matriculas';

    protected $fillable = [
        'codigo', 'aluno_id', 'escola_id', 'ano_letivo_id', 'serie_id', 'turma_id', 'data_matricula',
        'data_enturmacao', 'situacao', 'data_saida', 'motivo_saida', 'utiliza_transporte',
    ];

    protected $casts = [
        'data_matricula' => 'date', 'data_enturmacao' => 'date', 'data_saida' => 'date',
        'utiliza_transporte' => 'boolean',
    ];

    protected $attributes = ['situacao' => 'cursando', 'utiliza_transporte' => false];

    protected static function booted(): void
    {
        static::creating(function (Matricula $m) {
            $m->codigo ??= static::proximoCodigo((int) AnoLetivo::find($m->ano_letivo_id)?->ano);
            if ($m->turma_id && ! $m->data_enturmacao) {
                $m->data_enturmacao = $m->data_matricula;
            }
        });

        static::updating(function (Matricula $m) {
            if ($m->isDirty('turma_id') && $m->turma_id) {
                $m->data_enturmacao = now();
            }
        });
    }

    /** Código sequencial por ano: AAAA + 6 dígitos. */
    public static function proximoCodigo(int $ano): string
    {
        $ultimo = static::where('codigo', 'like', "{$ano}%")->max('codigo');

        return (string) ($ultimo ? ((int) $ultimo) + 1 : $ano * 1_000_000 + 1);
    }

    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class);
    }

    public function escola(): BelongsTo
    {
        return $this->belongsTo(Escola::class);
    }

    public function anoLetivo(): BelongsTo
    {
        return $this->belongsTo(AnoLetivo::class);
    }

    public function serie(): BelongsTo
    {
        return $this->belongsTo(Serie::class);
    }

    public function turma(): BelongsTo
    {
        return $this->belongsTo(Turma::class);
    }

    public function frequencias(): HasMany
    {
        return $this->hasMany(Frequencia::class);
    }

    public function rotas(): HasMany
    {
        return $this->hasMany(RotaAluno::class);
    }

    public function notas(): HasMany
    {
        return $this->hasMany(Nota::class);
    }

    public function situacaoNome(): string
    {
        return Edu::SITUACOES_MATRICULA[$this->situacao] ?? $this->situacao;
    }

    public function scopeVisiveisPara($query, ?User $user)
    {
        return $query->whereIn('escola_id', Escola::query()->visiveisPara($user)->select('id'));
    }
}
