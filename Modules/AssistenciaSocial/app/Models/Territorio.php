<?php

namespace Modules\AssistenciaSocial\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\AssistenciaSocial\Models\Concerns\NaUnidadeSuas;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

/** Território de abrangência de um CRAS/CREAS (bairros, sítios, distritos). */
class Territorio extends Model implements Auditable
{
    use AuditableTrait, NaUnidadeSuas;

    protected $table = 'soc_territorios';

    protected $fillable = ['unidade_id', 'nome', 'zona', 'localidades'];

    protected $casts = ['localidades' => 'array'];

    /** Unidade cujo território contém a localidade (bairro) informada — comparação sem acento e sem caixa. */
    public static function unidadeDaLocalidade(?string $localidade, string $tipo = 'cras'): ?int
    {
        if (! filled($localidade)) {
            return null;
        }
        $alvo = Str::lower(Str::ascii(trim($localidade)));

        return static::query()->whereHas('unidade', fn ($q) => $q->where('tipo', $tipo)->where('ativo', true))->get()
            ->first(fn (Territorio $t) => collect($t->localidades)->contains(fn ($l) => Str::lower(Str::ascii(trim($l))) === $alvo))
            ?->unidade_id;
    }
}
