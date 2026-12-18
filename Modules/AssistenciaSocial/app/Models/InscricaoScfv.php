<?php

namespace Modules\AssistenciaSocial\Models;

use App\Models\Pessoa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Modules\AssistenciaSocial\Support\Scfv;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Participação de uma pessoa num grupo do SCFV, com as situações prioritárias que a justificam. */
class InscricaoScfv extends Model implements Auditable
{
    use AuditableTrait;

    protected $table = 'soc_scfv_inscricoes';

    protected $fillable = [
        'grupo_id', 'pessoa_id', 'familia_id', 'inscrito_em', 'forma_acesso', 'situacoes_prioritarias', 'comprovacao',
        'situacao', 'desligado_em', 'motivo_desligamento', 'observacao', 'user_id',
    ];

    protected $attributes = ['situacao' => 'ativa'];

    protected $casts = ['inscrito_em' => 'date', 'desligado_em' => 'date', 'situacoes_prioritarias' => 'array', 'prioritario' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(function (InscricaoScfv $i) {
            $i->user_id ??= auth()->id();
            $i->inscrito_em ??= today();
            $i->familia_id = $i->pessoa?->familia_id;
            $i->situacoes_prioritarias = array_values(array_intersect(array_keys(Scfv::SITUACOES_PRIORITARIAS), $i->situacoes_prioritarias ?? [])) ?: null;
            $i->prioritario = (bool) $i->situacoes_prioritarias;
            if ($i->situacao === 'ativa') {
                $i->validarAtiva();
            }
        });
    }

    private function validarAtiva(): void
    {
        $grupo = $this->grupo;
        $erros = [];

        $outra = static::with('grupo')->where('pessoa_id', $this->pessoa_id)->where('situacao', 'ativa')->whereKeyNot($this->getKey())->first();
        if ($outra) {
            $erros['pessoa_id'] = "{$this->pessoa->nomeExibicao()} já participa do grupo \"{$outra->grupo->nome}\". Registre o desligamento de lá antes (motivo: transferência).";
        }

        $idade = $this->pessoa->data_nascimento?->diffInYears(Carbon::parse($this->inscrito_em));
        if (Scfv::idadeNaFaixa($idade === null ? null : (int) $idade, $grupo->faixa_etaria) === false) {
            $erros['pessoa_id'] = "{$this->pessoa->nomeExibicao()} tem ".(int) $idade.' anos; o grupo é de '.mb_strtolower($grupo->faixaRotulo()).'.';
        }

        if (! $this->exists || $this->isDirty('grupo_id') || $this->getOriginal('situacao') !== 'ativa') {
            $ocupadas = static::where('grupo_id', $grupo->id)->where('situacao', 'ativa')->whereKeyNot($this->getKey())->count();
            if ($ocupadas >= $grupo->capacidade) {
                $erros['grupo_id'] = "O grupo está lotado ({$ocupadas}/{$grupo->capacidade}).";
            }
        }

        if ($this->situacoes_prioritarias && blank($this->comprovacao)) {
            $erros['comprovacao'] = 'Informe o documento técnico que comprova a situação prioritária.';
        }

        if ($erros) {
            throw ValidationException::withMessages($erros);
        }
    }

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(GrupoScfv::class, 'grupo_id');
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class);
    }

    public function presencas(): HasMany
    {
        return $this->hasMany(PresencaScfv::class, 'inscricao_id');
    }

    public function desligar(string $motivo, $data = null, ?string $observacao = null): void
    {
        $this->update(['situacao' => 'desligada', 'desligado_em' => $data ?? today(), 'motivo_desligamento' => $motivo, 'observacao' => $observacao ?? $this->observacao]);
    }

    /** Percentual de presença nos encontros registrados (null = nenhum encontro ainda). */
    public function frequencia(): ?float
    {
        $total = $this->presencas()->count();

        return $total ? round(100 * $this->presencas()->where('presente', true)->count() / $total, 1) : null;
    }

    /** Faltas seguidas nos últimos encontros. */
    public function faltasSeguidas(): int
    {
        $faltas = 0;
        foreach ($this->presencas()->join('soc_scfv_encontros as e', 'e.id', '=', 'soc_scfv_presencas.encontro_id')
            ->orderByDesc('e.data')->limit(10)->pluck('presente') as $presente) {
            if ($presente) {
                break;
            }
            $faltas++;
        }

        return $faltas;
    }

    /** @return list<string> */
    public function situacoesRotulos(): array
    {
        return array_map(fn ($s) => Scfv::SITUACOES_PRIORITARIAS[$s] ?? $s, $this->situacoes_prioritarias ?? []);
    }
}
