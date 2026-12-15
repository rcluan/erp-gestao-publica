<?php

namespace App\Jobs;

use App\Actions\ExportarOrgao;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\URL;
use Throwable;

/** Exporta os dados de um órgão em segundo plano e avisa quem pediu (painel da plataforma). */
class ExportarOrgaoJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 3600;

    public int $tries = 1;

    public function __construct(public string $tenantId, public ?int $solicitanteId = null) {}

    public function handle(ExportarOrgao $exportar): void
    {
        $tenant = Tenant::findOrFail($this->tenantId);
        $arquivo = basename($exportar($tenant));

        if ($usuario = $this->solicitante()) {
            Notification::make()
                ->title("Exportação concluída: {$tenant->nome}")
                ->body("Arquivo {$arquivo}. O link de download vale por 24 horas.")
                ->success()
                ->actions([
                    Action::make('baixar')->label('Baixar')->button()
                        ->url(URL::temporarySignedRoute('exportacoes.download', now()->addDay(), ['arquivo' => $arquivo])),
                ])
                ->sendToDatabase($usuario);
        }
    }

    public function failed(?Throwable $e): void
    {
        if ($usuario = $this->solicitante()) {
            Notification::make()->title('Falha na exportação')->body($e?->getMessage())->danger()->sendToDatabase($usuario);
        }
    }

    private function solicitante(): ?User
    {
        return $this->solicitanteId ? User::find($this->solicitanteId) : null;
    }
}
