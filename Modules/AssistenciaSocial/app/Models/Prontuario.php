<?php

namespace Modules\AssistenciaSocial\Models;

use App\Models\Familia;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\AssistenciaSocial\Models\Concerns\NaUnidadeSuas;
use Modules\AssistenciaSocial\Support\Suas;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Prontuário SUAS (modelo MDS): um por família, na unidade de referência.
 * Atendimentos, encaminhamentos e visitas são ligados à FAMÍLIA, então o histórico anterior à abertura também aparece.
 */
class Prontuario extends Model implements Auditable
{
    use AuditableTrait, NaUnidadeSuas;

    protected $table = 'soc_prontuarios';

    protected $fillable = [
        'numero', 'familia_id', 'unidade_id', 'tecnico_id', 'aberto_em', 'forma_ingresso', 'situacao', 'arquivado_em',
        'motivo_arquivamento', 'moradia', 'vulnerabilidades', 'observacoes', 'aberto_por',
    ];

    protected $attributes = ['situacao' => 'ativo'];

    protected $casts = [
        'aberto_em' => 'date', 'arquivado_em' => 'date', 'moradia' => 'array', 'vulnerabilidades' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Prontuario $p) {
            $p->aberto_em ??= today();
            $p->aberto_por ??= auth()->id();
            $p->numero ??= static::proximoNumero((int) $p->aberto_em->format('Y'));
        });
        static::created(fn (Prontuario $p) => $p->sincronizarMembros());
    }

    /**
     * Visível à unidade de referência e às unidades que acompanham a família (ex.: CREAS no PAEFI).
     */
    public function scopeVisiveisPara($query, ?User $user)
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }
        if (Suas::veTodaRede($user)) {
            return $query;
        }
        $minhas = Suas::unidadesDo($user);

        return $query->where(fn ($q) => $q->whereIn('soc_prontuarios.unidade_id', $minhas)
            ->orWhereHas('acompanhamentos', fn ($a) => $a->whereIn('unidade_id', $minhas)->where('situacao', 'em_andamento')));
    }

    public function visivelPara(?User $user): bool
    {
        return $user && static::whereKey($this->getKey())->visiveisPara($user)->exists();
    }

    /** Numeração sequencial por ano: 0001/2027. */
    public static function proximoNumero(int $ano): string
    {
        $ultimo = static::where('numero', 'like', "%/{$ano}")->max('numero');

        return sprintf('%04d/%d', $ultimo ? ((int) strtok($ultimo, '/')) + 1 : 1, $ano);
    }

    public function familia(): BelongsTo
    {
        return $this->belongsTo(Familia::class)->withTrashed();
    }

    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tecnico_id');
    }

    public function membros(): HasMany
    {
        return $this->hasMany(ProntuarioMembro::class);
    }

    public function atendimentos(): HasMany
    {
        return $this->hasMany(Atendimento::class, 'familia_id', 'familia_id');
    }

    public function encaminhamentos(): HasMany
    {
        return $this->hasMany(Encaminhamento::class, 'familia_id', 'familia_id');
    }

    public function visitas(): HasMany
    {
        return $this->hasMany(Visita::class, 'familia_id', 'familia_id');
    }

    public function acompanhamentos(): HasMany
    {
        return $this->hasMany(Acompanhamento::class);
    }

    public function violacoes(): HasMany
    {
        return $this->hasMany(Violacao::class, 'familia_id', 'familia_id');
    }

    public function medidas(): HasMany
    {
        return $this->hasMany(MedidaSocioeducativa::class, 'familia_id', 'familia_id');
    }

    /** Participações de membros da família nos grupos do SCFV. */
    public function inscricoesScfv(): HasMany
    {
        return $this->hasMany(InscricaoScfv::class, 'familia_id', 'familia_id');
    }

    /** Benefícios eventuais pedidos por membros da família. */
    public function beneficios(): HasMany
    {
        return $this->hasMany(Beneficio::class, 'familia_id', 'familia_id');
    }

    public function acessos(): HasMany
    {
        return $this->hasMany(AcessoProntuario::class);
    }

    public function rotulo(): string
    {
        return "Prontuário {$this->numero}".($this->familia?->responsavel ? " — {$this->familia->responsavel->nome}" : '');
    }

    /** Inclui no prontuário quem entrou na família e marca como inativo quem saiu. */
    public function sincronizarMembros(): void
    {
        $atuais = $this->familia->membros()->pluck('id');
        foreach ($atuais as $pessoaId) {
            $this->membros()->updateOrCreate(['pessoa_id' => $pessoaId], ['ativo' => true]);
        }
        $this->membros()->whereNotIn('pessoa_id', $atuais)->update(['ativo' => false]);
    }

    public function registrarAcesso(string $acao): void
    {
        $this->acessos()->create(['user_id' => auth()->id(), 'acao' => $acao, 'ip' => request()?->ip()]);
    }

    /** Renda per capita com base nas rendas informadas no prontuário (membros ativos). */
    public function rendaPerCapita(): ?float
    {
        $ativos = $this->membros->where('ativo', true);
        if ($ativos->isEmpty() || $ativos->every(fn ($m) => $m->renda === null)) {
            return $this->familia?->rendaPerCapita();
        }

        return round($ativos->sum(fn ($m) => (float) $m->renda) / $ativos->count(), 2);
    }
}
