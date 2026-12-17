<?php

namespace Modules\Educacao\Filament\Pages;

use App\Support\Modulos\Modulos;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Modules\Educacao\Educacenso\Coleta;
use Modules\Educacao\Educacenso\Critica;
use Modules\Educacao\Educacenso\Gerador;
use Modules\Educacao\Educacenso\Leiaute;
use Modules\Educacao\Models\AnoLetivo;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/** Censo Escolar: pré-crítica dos dados da 1ª etapa e geração do arquivo de migração do Educacenso. */
class CensoEscolar extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Educação';

    protected static ?string $navigationLabel = 'Censo Escolar';

    protected static ?string $title = 'Censo Escolar (Educacenso)';

    protected static ?string $slug = 'educacao/censo-escolar';

    protected static ?int $navigationSort = 55;

    public ?array $data = [];

    private ?array $resultado = null;

    public static function canAccess(): bool
    {
        return Modulos::habilitado('educacao') && (auth()->user()?->can('edu.censo.exportar') ?? false);
    }

    public function mount(): void
    {
        $this->form->fill(['ano' => AnoLetivo::corrente()?->id ?? AnoLetivo::orderByDesc('ano')->value('id')]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Select::make('ano')->label('Ano letivo')->live()->required()
                ->options(fn () => AnoLetivo::orderByDesc('ano')->pluck('ano', 'id'))
                ->afterStateUpdated(fn () => $this->resultado = null),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form'),
            View::make('educacao::filament.censo-escolar')->viewData(fn () => $this->resultado()),
        ]);
    }

    /** @return array{ano: ?AnoLetivo, referencia: mixed, coleta: array, pendencias: Collection, leiaute: ?Leiaute, erros: int} */
    public function resultado(): array
    {
        if ($this->resultado !== null) {
            return $this->resultado;
        }
        $ano = AnoLetivo::find($this->data['ano'] ?? null);
        $coleta = $ano ? app(Coleta::class)->coletar($ano) : [];
        $pendencias = app(Critica::class)->analisar($coleta);

        return $this->resultado = [
            'ano' => $ano, 'referencia' => $ano?->dataReferenciaCenso(), 'coleta' => $coleta, 'pendencias' => $pendencias,
            'leiaute' => $ano ? Leiaute::doAno($ano->ano) : null, 'erros' => $pendencias->where('nivel', 'erro')->count(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('gerar')->label('Gerar arquivo do Educacenso')->icon(Heroicon::OutlinedArrowDownTray)
                ->disabled(fn () => ! $this->resultado()['leiaute'] || $this->resultado()['erros'] > 0)
                ->tooltip(fn () => match (true) {
                    ! $this->resultado()['leiaute'] => 'Leiaute do INEP para '.($this->resultado()['ano']?->ano ?? 'este ano').' ainda não configurado.',
                    $this->resultado()['erros'] > 0 => 'Corrija os erros antes de gerar o arquivo.',
                    default => null,
                })
                ->action(fn () => $this->baixar()),
        ];
    }

    public function baixar(): ?StreamedResponse
    {
        ['ano' => $ano, 'coleta' => $coleta, 'leiaute' => $leiaute, 'erros' => $erros] = $this->resultado();
        if (! $leiaute || $erros > 0) {
            Notification::make()->title('Arquivo não gerado: há erros ou falta o leiaute do ano.')->danger()->send();

            return null;
        }

        try {
            $conteudo = app(Gerador::class)->gerar($coleta, $leiaute);
        } catch (\InvalidArgumentException $e) {
            Notification::make()->title('Leiaute incompleto')->body($e->getMessage())->danger()->send();

            return null;
        }

        return response()->streamDownload(fn () => print ($conteudo), "educacenso-{$ano->ano}-matricula-inicial.txt", ['Content-Type' => 'text/plain']);
    }
}
