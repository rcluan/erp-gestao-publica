<?php

namespace Modules\AssistenciaSocial\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\AssistenciaSocial\Models\Concerns\NaUnidadeSuas;
use Modules\AssistenciaSocial\Support\Scfv;
use Modules\AssistenciaSocial\Support\Suas;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Grupo do SCFV, referenciado a um CRAS (execução direta ou por OSC parceira). */
class GrupoScfv extends Model implements Auditable
{
    use AuditableTrait, NaUnidadeSuas {
        NaUnidadeSuas::scopeVisiveisPara as visiveisNaUnidade;
    }

    protected $table = 'soc_scfv_grupos';

    protected $fillable = [
        'unidade_id', 'nome', 'faixa_etaria', 'executor', 'local', 'orientador_id', 'tecnico_id', 'capacidade',
        'dias_semana', 'horario_inicio', 'horario_fim', 'ativo', 'observacoes',
    ];

    protected $attributes = ['ativo' => true];

    protected $casts = ['dias_semana' => 'array', 'ativo' => 'boolean'];

    /** Equipe da unidade, quem vê a rede toda e o(a) orientador(a) social do grupo (que pode ser de uma OSC). */
    public function scopeVisiveisPara($query, ?User $user)
    {
        if (! $user || Suas::veTodaRede($user)) {
            return $this->visiveisNaUnidade($query, $user);
        }

        return $query->where(fn ($q) => $q->whereIn($this->qualifyColumn('unidade_id'), Suas::unidadesDo($user))
            ->orWhere($this->qualifyColumn('orientador_id'), $user->id));
    }

    public function visivelPara(?User $user): bool
    {
        return $user && (Suas::veTodaRede($user) || in_array($this->unidade_id, Suas::unidadesDo($user)) || $this->orientador_id === $user->id);
    }

    public function orientador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'orientador_id');
    }

    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tecnico_id');
    }

    public function inscricoes(): HasMany
    {
        return $this->hasMany(InscricaoScfv::class, 'grupo_id');
    }

    public function ativas(): HasMany
    {
        return $this->inscricoes()->where('situacao', 'ativa');
    }

    public function encontros(): HasMany
    {
        return $this->hasMany(EncontroScfv::class, 'grupo_id');
    }

    /** Inscrições ativas numa data (para a chamada do encontro). */
    public function participantesEm($data)
    {
        return $this->inscricoes()->with('pessoa')
            ->whereDate('inscrito_em', '<=', $data)
            ->where(fn ($q) => $q->where('situacao', 'ativa')->orWhereDate('desligado_em', '>', $data))
            ->get()->sortBy(fn (InscricaoScfv $i) => $i->pessoa->nomeExibicao())->values();
    }

    public function vagasLivres(): int
    {
        return max(0, $this->capacidade - $this->ativas()->count());
    }

    public function horario(): ?string
    {
        $dias = collect($this->dias_semana ?? [])->sort()->map(fn ($d) => Scfv::DIAS_SEMANA[$d] ?? $d)->implode(', ');
        $horas = $this->horario_inicio ? substr($this->horario_inicio, 0, 5).($this->horario_fim ? '–'.substr($this->horario_fim, 0, 5) : '') : null;

        return trim("{$dias} {$horas}") ?: null;
    }

    public function faixaRotulo(): string
    {
        return Scfv::rotuloFaixa($this->faixa_etaria);
    }
}
