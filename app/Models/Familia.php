<?php

namespace App\Models;

use App\Models\Concerns\TemEndereco;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Família / domicílio (unidade de referência do SUAS e do CadÚnico). */
class Familia extends Model implements Auditable
{
    use AuditableTrait, SoftDeletes, TemEndereco;

    protected $fillable = ['responsavel_id', 'codigo_familiar', 'cadunico_atualizado_em', 'renda_familiar_total', 'observacoes'];

    protected $casts = [
        'cadunico_atualizado_em' => 'date',
        'renda_familiar_total' => 'decimal:2',
    ];

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'responsavel_id');
    }

    public function membros(): HasMany
    {
        return $this->hasMany(Pessoa::class);
    }

    /** Rótulo para listas e selects: "Família #12 — Nome do responsável". */
    public function rotulo(): string
    {
        return "Família #{$this->id}".($this->responsavel ? " — {$this->responsavel->nome}" : '');
    }

    /** Busca por nº da família, código CadÚnico ou nome do responsável. */
    public function scopeBuscar($query, string $termo)
    {
        $termo = trim($termo);

        return $query->where(fn ($q) => $q
            ->where('codigo_familiar', 'ilike', "%{$termo}%")
            ->orWhereHas('responsavel', fn ($r) => $r->where('nome', 'ilike', "%{$termo}%"))
            ->when(ctype_digit(ltrim($termo, '#')), fn ($q) => $q->orWhere('id', (int) ltrim($termo, '#'))));
    }

    public function rendaPerCapita(): ?float
    {
        $qtd = $this->membros()->count();

        return ($this->renda_familiar_total !== null && $qtd > 0)
            ? round((float) $this->renda_familiar_total / $qtd, 2)
            : null;
    }

    /** Define o responsável familiar e garante que ele seja membro com parentesco "responsavel". */
    public function definirResponsavel(Pessoa $pessoa): void
    {
        $this->membros()->where('parentesco', 'responsavel')->whereKeyNot($pessoa->getKey())
            ->update(['parentesco' => null]);

        $pessoa->update(['familia_id' => $this->getKey(), 'parentesco' => 'responsavel']);
        $this->update(['responsavel_id' => $pessoa->getKey()]);
    }
}
