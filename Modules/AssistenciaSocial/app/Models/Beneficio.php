<?php

namespace Modules\AssistenciaSocial\Models;

use App\Models\Pessoa;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use Modules\AssistenciaSocial\Models\Concerns\NaUnidadeSuas;
use Modules\AssistenciaSocial\Support\Beneficios;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Solicitação de benefício eventual e o seu andamento (parecer técnico, concessão e entrega). */
class Beneficio extends Model implements Auditable
{
    use AuditableTrait, NaUnidadeSuas;

    protected $table = 'soc_beneficios';

    protected $fillable = [
        'tipo_id', 'unidade_id', 'pessoa_id', 'familia_id', 'solicitado_em', 'motivo', 'item', 'quantidade', 'valor_solicitado',
        'situacao', 'parecer_resultado', 'parecer', 'parecer_por', 'parecer_em', 'valor_concedido', 'decidido_por', 'decidido_em',
        'justificativa', 'entregue_em', 'entregue_por', 'recebedor_nome', 'recebedor_documento', 'observacao_entrega', 'user_id',
    ];

    protected $attributes = ['situacao' => 'solicitado', 'quantidade' => 1];

    protected $casts = [
        'solicitado_em' => 'date', 'decidido_em' => 'date', 'entregue_em' => 'date', 'parecer_em' => 'datetime',
        'valor_solicitado' => 'decimal:2', 'valor_concedido' => 'decimal:2',
        'motivo' => 'encrypted', 'parecer' => 'encrypted',
    ];

    /** Motivo e parecer descrevem a vulnerabilidade da família: ficam fora da trilha de auditoria. */
    protected $auditExclude = ['motivo', 'parecer'];

    protected static function booted(): void
    {
        static::saving(function (Beneficio $b) {
            $b->user_id ??= auth()->id();
            $b->solicitado_em ??= today();
            $b->familia_id = Pessoa::withTrashed()->find($b->pessoa_id)?->familia_id;
            if (! $b->exists || $b->isDirty(['tipo_id', 'item', 'quantidade', 'valor_solicitado', 'pessoa_id'])) {
                if (in_array($b->situacao, Beneficios::EM_ANALISE, true)) {
                    $b->validarSolicitacao();
                }
            }
        });
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoBeneficio::class, 'tipo_id');
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class)->withTrashed();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function parecerista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parecer_por');
    }

    public function decisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decidido_por');
    }

    public function entregador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entregue_por');
    }

    public function numero(): string
    {
        return $this->id.'/'.($this->solicitado_em ?? today())->format('Y');
    }

    public function emAnalise(): bool
    {
        return in_array($this->situacao, Beneficios::EM_ANALISE, true);
    }

    /** O que será dado: o item (bem/serviço) ou o valor em dinheiro. */
    public function descricaoDoQueSeraConcedido(): string
    {
        if ($this->tipo->pecuniario()) {
            return Beneficios::moeda((float) ($this->valor_concedido ?? $this->valor_solicitado));
        }

        return trim("{$this->quantidade} × {$this->item}".($this->valor_concedido !== null ? ' ('.Beneficios::moeda((float) $this->valor_concedido).')' : ''));
    }

    /** Regras de quem pede: tipo vigente, item/valor coerentes com a forma, teto do tipo e limite por família. */
    public function validarSolicitacao(): void
    {
        $tipo = $this->tipo;
        $erros = [];

        if (! $tipo->ativo && (! $this->exists || $this->isDirty('tipo_id'))) {
            $erros['tipo_id'] = "O tipo \"{$tipo->nome}\" está desativado.";
        }

        if ($tipo->pecuniario()) {
            if ((float) $this->valor_solicitado <= 0) {
                $erros['valor_solicitado'] = 'Informe o valor solicitado.';
            }
        } elseif (blank($this->item)) {
            $erros['item'] = 'Informe o bem ou serviço solicitado.';
        }

        if ($tipo->valor_maximo !== null && $this->valor_solicitado !== null && (float) $this->valor_solicitado > (float) $tipo->valor_maximo) {
            $erros['valor_solicitado'] = 'O valor máximo deste benefício é '.Beneficios::moeda((float) $tipo->valor_maximo).'.';
        }

        if ($msg = $this->mensagemLimite()) {
            $erros['tipo_id'] = $msg;
        }

        if ($erros) {
            throw ValidationException::withMessages($erros);
        }
    }

    /** Quantas concessões do tipo a família (ou a pessoa, sem família) já recebeu no período. */
    public function concessoesNoPeriodo(): int
    {
        return static::where('tipo_id', $this->tipo_id)
            ->whereIn('situacao', Beneficios::CONCEDIDAS)
            ->whereDate('decidido_em', '>', today()->subMonths($this->tipo->periodo_meses))
            ->when($this->familia_id, fn ($q) => $q->where('familia_id', $this->familia_id), fn ($q) => $q->where('pessoa_id', $this->pessoa_id))
            ->whereKeyNot($this->getKey())
            ->count();
    }

    /** Mensagem de bloqueio se o limite do tipo para a família já foi atingido. */
    public function mensagemLimite(): ?string
    {
        $tipo = $this->tipo;
        if (! $tipo->limite_por_familia) {
            return null;
        }
        $n = $this->concessoesNoPeriodo();

        return $n >= $tipo->limite_por_familia
            ? "O limite de {$tipo->limite_por_familia} concessão(ões) de \"{$tipo->nome}\" por família a cada {$tipo->periodo_meses} meses já foi atingido ({$n} no período)."
            : null;
    }
}
