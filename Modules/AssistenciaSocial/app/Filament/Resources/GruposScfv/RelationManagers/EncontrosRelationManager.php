<?php

namespace Modules\AssistenciaSocial\Filament\Resources\GruposScfv\RelationManagers;

use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;
use Modules\AssistenciaSocial\Actions\FrequenciaScfv;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\GrupoScfvResource;
use Modules\AssistenciaSocial\Models\EncontroScfv;
use Modules\AssistenciaSocial\Models\GrupoScfv;
use Modules\AssistenciaSocial\Models\InscricaoScfv;

/** Encontros do grupo com o tema trabalhado e a chamada. */
class EncontrosRelationManager extends RelationManager
{
    protected static string $relationship = 'encontros';

    protected static ?string $title = 'Encontros e frequência';

    public function isReadOnly(): bool
    {
        return false;
    }

    private function grupo(): GrupoScfv
    {
        return $this->getOwnerRecord();
    }

    /** @return array<int, Component> */
    private function campos(): array
    {
        $participantes = fn ($get) => filled($get('data'))
            ? $this->grupo()->participantesEm($get('data'))->mapWithKeys(fn (InscricaoScfv $i) => [$i->id => $i->pessoa->nomeExibicao()])->all()
            : [];

        return [
            DatePicker::make('data')->label('Data do encontro')->required()->default(today())->maxDate(today())->live()
                ->afterStateUpdated(fn ($set, $get) => $set('presentes', array_keys($participantes($get)))),
            TextInput::make('tema')->label('Tema / atividade')->required()->maxLength(200)
                ->placeholder('Ex.: Oficina de música — convivência e respeito às diferenças'),
            Textarea::make('registro')->label('Registro do encontro')->rows(2),
            CheckboxList::make('presentes')->label('Chamada: marque os presentes')->options($participantes)
                ->columns(2)->bulkToggleable()->default(fn ($get) => array_keys($participantes($get))),
        ];
    }

    private function registrar(array $data, ?EncontroScfv $encontro = null): void
    {
        try {
            app(FrequenciaScfv::class)->registrar($this->grupo(), $data, $data['presentes'] ?? [], $encontro);
        } catch (ValidationException $e) {
            throw GrupoScfvResource::errosNoFormulario($e, 'mountedActions.0.data');
        }
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('usuario')
                ->withCount(['presencas', 'presencas as presentes_count' => fn ($q) => $q->where('presente', true)]))
            ->columns([
                TextColumn::make('data')->date('d/m/Y')->sortable(),
                TextColumn::make('tema')->label('Tema / atividade')->wrap()->description(fn (EncontroScfv $record) => str($record->registro)->limit(120)),
                TextColumn::make('presentes_count')->label('Presentes')
                    ->formatStateUsing(fn ($state, EncontroScfv $record) => "{$state} de {$record->presencas_count}"),
                TextColumn::make('usuario.name')->label('Registrado por')->placeholder('—'),
            ])
            ->headerActions([
                Action::make('registrar')->label('Registrar encontro')->icon(Heroicon::OutlinedCalendarDays)
                    ->visible(fn () => GrupoScfvResource::podeRegistrarFrequencia($this->grupo()))
                    ->schema($this->campos())->modalSubmitActionLabel('Salvar chamada')
                    ->action(fn (array $data) => $this->registrar($data))
                    ->successNotificationTitle('Encontro e chamada registrados.'),
            ])
            ->recordActions([
                Action::make('chamada')->label('Corrigir chamada')->icon(Heroicon::OutlinedPencilSquare)
                    ->visible(fn () => GrupoScfvResource::podeRegistrarFrequencia($this->grupo()))
                    ->fillForm(fn (EncontroScfv $record) => [
                        'data' => $record->data->toDateString(), 'tema' => $record->tema, 'registro' => $record->registro,
                        'presentes' => $record->presencas()->where('presente', true)->pluck('inscricao_id')->all(),
                    ])
                    ->schema($this->campos())->modalSubmitActionLabel('Salvar chamada')
                    ->action(fn (EncontroScfv $record, array $data) => $this->registrar($data, $record))
                    ->successNotificationTitle('Chamada atualizada.'),
            ])
            ->defaultSort('data', 'desc');
    }
}
