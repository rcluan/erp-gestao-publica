<?php

namespace Modules\Educacao\Filament\Widgets;

use Filament\Widgets\Widget;
use Modules\Educacao\Actions\TransporteEscolar;
use Modules\Educacao\Models\AnoLetivo;

/** Alertas da frota e das rotas (exibido na lista de rotas). */
class PendenciasTransporte extends Widget
{
    protected string $view = 'educacao::widgets.pendencias-transporte';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isDiscovered = false;

    protected function getViewData(): array
    {
        $ano = AnoLetivo::corrente();

        return ['alertas' => $ano ? app(TransporteEscolar::class)->pendencias($ano) : collect()];
    }
}
