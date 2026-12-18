<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers;

use App\Support\Modulos\Modulos;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\GrupoScfvResource;
use Modules\AssistenciaSocial\Models\InscricaoScfv;
use Modules\AssistenciaSocial\Support\Scfv;

/** Membros da família nos grupos do SCFV. */
class ScfvRelationManager extends RelationManager
{
    protected static string $relationship = 'inscricoesScfv';

    protected static ?string $title = 'SCFV';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Modulos::habilitado('assistencia-social.scfv') && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['pessoa', 'grupo.unidade'])
                ->withCount(['presencas', 'presencas as presentes_count' => fn ($q) => $q->where('presente', true)]))
            ->columns([
                TextColumn::make('pessoa.nome')->label('Participante')
                    ->formatStateUsing(fn ($state, InscricaoScfv $record) => $record->pessoa->nomeExibicao()),
                TextColumn::make('grupo.nome')->label('Grupo')
                    ->description(fn (InscricaoScfv $record) => $record->grupo->faixaRotulo().' · '.$record->grupo->unidade?->nome)
                    ->url(fn (InscricaoScfv $record) => GrupoScfvResource::canView($record->grupo) ? GrupoScfvResource::getUrl('view', ['record' => $record->grupo]) : null),
                TextColumn::make('inscrito_em')->label('Inscrição')->date('d/m/Y'),
                TextColumn::make('prioritario')->label('Público prioritário')->badge()->wrap()
                    ->state(fn (InscricaoScfv $record) => $record->prioritario ? $record->situacoesRotulos() : 'Não')
                    ->color(fn (InscricaoScfv $record) => $record->prioritario ? 'warning' : 'gray'),
                TextColumn::make('frequencia')->label('Frequência')->placeholder('Sem encontros')
                    ->state(fn (InscricaoScfv $record) => $record->presencas_count ? round(100 * $record->presentes_count / $record->presencas_count).'%' : null),
                TextColumn::make('situacao')->label('Situação')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'ativa' ? 'Ativa' : 'Desligada')
                    ->color(fn ($state) => $state === 'ativa' ? 'success' : 'gray')
                    ->description(fn (InscricaoScfv $record) => $record->desligado_em
                        ? $record->desligado_em->format('d/m/Y').' · '.(Scfv::MOTIVOS_DESLIGAMENTO[$record->motivo_desligamento] ?? '') : null),
            ])
            ->defaultSort('inscrito_em', 'desc');
    }
}
