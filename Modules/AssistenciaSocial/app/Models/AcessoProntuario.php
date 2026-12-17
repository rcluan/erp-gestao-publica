<?php

namespace Modules\AssistenciaSocial\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Registro de leitura/impressão de prontuário (LGPD: quem acessou dado sensível, quando e de onde). */
class AcessoProntuario extends Model
{
    public const UPDATED_AT = null;

    public const ACOES = ['visualizar' => 'Visualizou', 'imprimir' => 'Imprimiu'];

    protected $table = 'soc_acessos_prontuario';

    protected $fillable = ['prontuario_id', 'user_id', 'acao', 'ip'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
