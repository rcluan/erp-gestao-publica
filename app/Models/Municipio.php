<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/** Município do IBGE (tabela central de referência). */
class Municipio extends Model
{
    use CentralConnection;

    protected $primaryKey = 'codigo';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['codigo', 'nome', 'uf'];

    public function rotulo(): string
    {
        return "{$this->nome} / {$this->uf}";
    }

    /** Opções para selects pesquisáveis: "Crato", "crato ce", "2304202". */
    public static function buscar(string $termo, int $limite = 30): array
    {
        $termo = trim($termo);
        $uf = null;
        if (preg_match('/^(.*?)[\s\/-]+([A-Za-z]{2})$/', $termo, $m)) {
            [$termo, $uf] = [trim($m[1]), strtoupper($m[2])];
        }

        return static::query()
            ->when(ctype_digit($termo), fn ($q) => $q->where('codigo', 'like', "{$termo}%"),
                fn ($q) => $q->where('nome_busca', 'like', '%'.Str::lower(Str::ascii($termo)).'%'))
            ->when($uf, fn ($q) => $q->where('uf', $uf))
            ->orderBy('nome')->limit($limite)->get()
            ->mapWithKeys(fn (Municipio $m) => [$m->codigo => $m->rotulo()])->all();
    }

    public static function rotuloDe(?string $codigo): ?string
    {
        return $codigo ? static::find($codigo)?->rotulo() : null;
    }
}
