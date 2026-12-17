<?php

namespace Modules\Educacao\Models;

use App\Models\Concerns\TemEndereco;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

class Escola extends Model implements Auditable
{
    use AuditableTrait, SoftDeletes, TemEndereco;

    protected $table = 'edu_escolas';

    protected $fillable = ['unidade_id', 'nome', 'codigo_inep', 'zona', 'telefone', 'email', 'diretor_id', 'ativo', 'dependencia_administrativa', 'situacao_funcionamento', 'localizacao_diferenciada'];

    protected $attributes = ['ativo' => true, 'zona' => 'urbana', 'dependencia_administrativa' => 'municipal', 'situacao_funcionamento' => 'em_atividade', 'localizacao_diferenciada' => 'nenhuma'];

    protected $casts = ['ativo' => 'boolean'];

    /** Cria/sincroniza a unidade organizacional espelho (tipo "escola"). */
    protected static function booted(): void
    {
        static::creating(function (Escola $escola) {
            if (! $escola->unidade_id) {
                $escola->unidade_id = Unidade::create([
                    'nome' => $escola->nome, 'tipo' => 'escola', 'codigo_externo' => $escola->codigo_inep,
                    'parent_id' => Unidade::where('tipo', 'secretaria')->where('nome', 'ilike', '%educa%')->value('id'),
                ])->id;
            }
        });

        static::updated(function (Escola $escola) {
            if ($escola->wasChanged(['nome', 'codigo_inep', 'ativo'])) {
                $escola->unidade?->update(['nome' => $escola->nome, 'codigo_externo' => $escola->codigo_inep, 'ativo' => $escola->ativo]);
            }
        });
    }

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    public function diretor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diretor_id');
    }

    public function gestores(): HasMany
    {
        return $this->hasMany(GestorEscolar::class);
    }

    public function turmas(): HasMany
    {
        return $this->hasMany(Turma::class);
    }

    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class);
    }

    /** Escolas que o usuário pode ver: toda a rede ou só as das suas unidades. */
    public function scopeVisiveisPara($query, ?User $user)
    {
        if (! $user || $user->can('edu.rede.todas')) {
            return $query;
        }

        $unidades = $user->unidades()->pluck('unidades.id')->push($user->unidade_id)->filter()->all();

        return $query->whereIn('unidade_id', $unidades);
    }
}
