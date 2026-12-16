<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class DocumentoEmitido extends Model
{
    protected $table = 'documentos_emitidos';

    protected $fillable = ['codigo', 'modulo', 'tipo', 'titulo', 'referencia_type', 'referencia_id', 'resumo', 'hash', 'emitido_por', 'cancelado_em'];

    protected $casts = ['resumo' => 'array', 'cancelado_em' => 'datetime'];

    /** Alfabeto sem caracteres ambíguos (0/O, 1/I/L). */
    private const ALFABETO = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public static function novoCodigo(): string
    {
        do {
            $c = collect(range(1, 12))->map(fn () => self::ALFABETO[random_int(0, strlen(self::ALFABETO) - 1)])->implode('');
            $codigo = implode('-', str_split($c, 4));
        } while (static::where('codigo', $codigo)->exists());

        return $codigo;
    }

    public static function normalizarCodigo(string $codigo): string
    {
        $c = preg_replace('/[^A-Z0-9]/', '', Str::upper($codigo));

        return implode('-', str_split(substr($c, 0, 12), 4));
    }

    /** "Ana Clara de Souza" → "Ana C. de S." (exibição pública mínima). */
    public static function mascararNome(?string $nome): ?string
    {
        if (! $nome) {
            return null;
        }
        $partes = preg_split('/\s+/', trim($nome));
        $primeiro = array_shift($partes);

        return trim($primeiro.' '.collect($partes)->map(fn ($p) => in_array(mb_strtolower($p), ['de', 'da', 'do', 'dos', 'das', 'e'], true) ? mb_strtolower($p) : mb_substr($p, 0, 1).'.')->implode(' '));
    }

    public function referencia(): MorphTo
    {
        return $this->morphTo();
    }

    public function emissor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emitido_por');
    }
}
