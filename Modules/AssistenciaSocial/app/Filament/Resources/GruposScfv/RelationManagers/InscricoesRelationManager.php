<?php

namespace Modules\AssistenciaSocial\Filament\Resources\GruposScfv\RelationManagers;

use App\Models\Pessoa;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\GrupoScfvResource;
use Modules\AssistenciaSocial\Filament\Support\CamposSuas;
use Modules\AssistenciaSocial\Models\GrupoScfv;
use Modules\AssistenciaSocial\Models\InscricaoScfv;
use Modules\AssistenciaSocial\Support\Scfv;
use Modules\AssistenciaSocial\Support\Suas;

/** Participantes do grupo: inscrição, situações prioritárias, frequência e desligamento. */
class InscricoesRelationManager extends RelationManager
{
    protected static string $relationship = 'inscricoes';

    protected static ?string $title = 'Participantes';

    public function isReadOnly(): bool
    {
        return false;
    }

    private function podeGerenciar(): bool
    {
        return GrupoScfvResource::canEdit($this->getOwnerRecord());
    }

    /** @return array<int, Component> */
    private function camposPrioritario(): array
    {
        return [
            CheckboxList::make('situacoes_prioritarias')->label('Situações prioritárias (Res. CNAS 1/2013)')
                ->options(Scfv::SITUACOES_PRIORITARIAS)->columns(2)->columnSpanFull()->live()
                ->helperText(function ($get) {
                    $pessoa = Pessoa::find($get('pessoa_id'));
                    $sugestoes = $pessoa ? Scfv::situacoesSugeridas($pessoa) : [];

                    return $sugestoes
                        ? 'Sugeridas pelo sistema: '.collect($sugestoes)->map(fn ($origem, $s) => Scfv::SITUACOES_PRIORITARIAS[$s]." ({$origem})")->implode('; ').'. Confirme antes de salvar.'
                        : 'Deixe em branco se a pessoa não pertence ao público prioritário.';
                }),
            TextInput::make('comprovacao')->label('Documento técnico que comprova')->maxLength(200)->columnSpanFull()
                ->required(fn ($get) => filled($get('situacoes_prioritarias')))
                ->visible(fn ($get) => filled($get('situacoes_prioritarias')))
                ->placeholder('Ex.: relatório técnico do CREAS nº 15/2026, guia do Conselho Tutelar'),
        ];
    }

    private function salvar(callable $gravar): void
    {
        try {
            $gravar();
        } catch (ValidationException $e) {
            throw GrupoScfvResource::errosNoFormulario($e, 'mountedActions.0.data');
        }
    }

    public function table(Table $table): Table
    {
        $veSituacoes = Scfv::veSituacoes();

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('pessoa')
                ->withCount(['presencas', 'presencas as presentes_count' => fn ($q) => $q->where('presente', true)]))
            ->columns([
                TextColumn::make('pessoa.nome')->label('Participante')->searchable()
                    ->formatStateUsing(fn ($state, InscricaoScfv $record) => $record->pessoa->nomeExibicao())
                    ->description(fn (InscricaoScfv $record) => collect([
                        $record->pessoa->idade() !== null ? $record->pessoa->idade().' anos' : null,
                        $record->pessoa->nis ? "NIS {$record->pessoa->nis}" : null,
                    ])->filter()->implode(' · ')),
                TextColumn::make('inscrito_em')->label('Inscrição')->date('d/m/Y')->sortable(),
                TextColumn::make('prioritario')->label('Público prioritário')->badge()->wrap()
                    ->state(fn (InscricaoScfv $record) => ! $record->prioritario ? 'Não' : ($veSituacoes ? $record->situacoesRotulos() : 'Sim'))
                    ->color(fn (InscricaoScfv $record) => $record->prioritario ? 'warning' : 'gray'),
                TextColumn::make('frequencia')->label('Frequência')
                    ->state(fn (InscricaoScfv $record) => $record->presencas_count ? round(100 * $record->presentes_count / $record->presencas_count).'%' : null)
                    ->placeholder('Sem encontros')
                    ->description(fn (InscricaoScfv $record) => ($f = $record->situacao === 'ativa' ? $record->faltasSeguidas() : 0) >= Scfv::FALTAS_ALERTA
                        ? "{$f} faltas seguidas: contatar a família" : null)
                    ->color(fn (InscricaoScfv $record) => $record->situacao === 'ativa' && $record->faltasSeguidas() >= Scfv::FALTAS_ALERTA ? 'danger' : null),
                TextColumn::make('situacao')->label('Situação')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'ativa' ? 'Ativa' : 'Desligada')
                    ->color(fn ($state) => $state === 'ativa' ? 'success' : 'gray')
                    ->description(fn (InscricaoScfv $record) => $record->desligado_em
                        ? $record->desligado_em->format('d/m/Y').' · '.(Scfv::MOTIVOS_DESLIGAMENTO[$record->motivo_desligamento] ?? '') : null),
            ])
            ->filters([
                SelectFilter::make('situacao')->label('Situação')->options(['ativa' => 'Ativa', 'desligada' => 'Desligada'])->default('ativa'),
                TernaryFilter::make('prioritario')->label('Público prioritário'),
            ])
            ->headerActions([
                Action::make('inscrever')->label('Inscrever participante')->icon(Heroicon::OutlinedUserPlus)
                    ->visible(fn () => $this->podeGerenciar())
                    ->modalDescription(fn () => ($g = $this->getOwnerRecord()) instanceof GrupoScfv
                        ? "{$g->faixaRotulo()} · {$g->vagasLivres()} vaga(s) livre(s) de {$g->capacidade}" : null)
                    ->schema([
                        CamposSuas::pessoa('pessoa_id', 'Pessoa')->live()
                            ->afterStateUpdated(fn ($state, $set) => $set('situacoes_prioritarias',
                                array_keys(($p = Pessoa::find($state)) ? Scfv::situacoesSugeridas($p) : []))),
                        DatePicker::make('inscrito_em')->label('Data da inscrição')->required()->default(today())->maxDate(today()),
                        Select::make('forma_acesso')->label('Forma de acesso')->options(Suas::FORMAS_INGRESSO)->default('demanda_espontanea'),
                        ...$this->camposPrioritario(),
                    ])
                    ->modalSubmitActionLabel('Inscrever')
                    ->action(fn (array $data) => $this->salvar(fn () => InscricaoScfv::create([...$data, 'grupo_id' => $this->getOwnerRecord()->id])))
                    ->successNotificationTitle('Participante inscrito(a).'),
            ])
            ->recordActions([
                Action::make('editar')->label('Editar')->icon(Heroicon::OutlinedPencilSquare)
                    ->visible(fn (InscricaoScfv $record) => $record->situacao === 'ativa' && $this->podeGerenciar())
                    ->fillForm(fn (InscricaoScfv $record) => $record->only(['pessoa_id', 'inscrito_em', 'forma_acesso', 'situacoes_prioritarias', 'comprovacao']))
                    ->schema([
                        Hidden::make('pessoa_id')->dehydrated(false),
                        DatePicker::make('inscrito_em')->label('Data da inscrição')->required()->maxDate(today()),
                        Select::make('forma_acesso')->label('Forma de acesso')->options(Suas::FORMAS_INGRESSO),
                        ...$this->camposPrioritario(),
                    ])
                    ->modalSubmitActionLabel('Salvar')
                    ->action(fn (InscricaoScfv $record, array $data) => $this->salvar(fn () => $record->update($data)))
                    ->successNotificationTitle('Inscrição atualizada.'),
                Action::make('desligar')->label('Desligar')->icon(Heroicon::OutlinedArrowRightStartOnRectangle)->color('gray')
                    ->visible(fn (InscricaoScfv $record) => $record->situacao === 'ativa' && $this->podeGerenciar())
                    ->schema([
                        DatePicker::make('data')->label('Data do desligamento')->required()->default(today())->maxDate(today()),
                        Select::make('motivo')->options(Scfv::MOTIVOS_DESLIGAMENTO)->required(),
                        TextInput::make('observacao')->label('Observação')->maxLength(300),
                    ])
                    ->modalSubmitActionLabel('Desligar')
                    ->action(fn (InscricaoScfv $record, array $data) => $record->desligar($data['motivo'], $data['data'], $data['observacao'] ?? null))
                    ->successNotificationTitle('Participante desligado(a) do grupo.'),
            ])
            ->defaultSort('inscrito_em', 'desc');
    }
}
