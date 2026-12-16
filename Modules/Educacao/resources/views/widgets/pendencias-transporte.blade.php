<x-filament-widgets::widget>
    <x-filament::section :heading="'Pendências do transporte'" :description="$alertas->isEmpty() ? 'Nenhuma pendência: frota, condutores e rotas em dia.' : $alertas->count().' pendência(s)'" collapsible :collapsed="$alertas->count() > 6">
        @if ($alertas->isNotEmpty())
            <ul style="margin: 0; padding-left: 1.1rem; list-style: disc;">
                @foreach ($alertas as $a)
                    <li style="color: {{ $a['nivel'] === 'danger' ? 'rgb(220 38 38)' : 'rgb(202 138 4)' }}; margin: 2px 0;">{{ $a['mensagem'] }}</li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
