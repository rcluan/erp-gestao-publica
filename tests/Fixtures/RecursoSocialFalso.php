<?php

namespace Tests\Fixtures;

use App\Filament\Concerns\PertenceAModulo;
use App\Models\Unidade;
use Filament\Resources\Resource;

/** Resource mínimo de um módulo licenciável, só para testar o bloqueio por licença. */
class RecursoSocialFalso extends Resource
{
    use PertenceAModulo;

    protected static string $modulo = 'assistencia-social';

    protected static ?string $model = Unidade::class;
}
