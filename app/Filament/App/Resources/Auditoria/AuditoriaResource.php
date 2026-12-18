<?php

namespace App\Filament\App\Resources\Auditoria;

use App\Filament\App\Resources\Auditoria\Pages\ListAuditoria;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Models\User;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use OwenIt\Auditing\Models\Audit;
use UnitEnum;

/** Trilha de auditoria do órgão (quem alterou o quê, quando, de onde). Somente leitura. */
class AuditoriaResource extends Resource
{
    use RotuloEmPortugues;

    protected static ?string $model = Audit::class;

    protected static ?string $slug = 'auditoria';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Administração';

    protected static ?int $navigationSort = 99;

    protected static ?string $modelLabel = 'registro de auditoria';

    protected static ?string $pluralModelLabel = 'auditoria';

    public const EVENTOS = [
        'created' => 'Criação',
        'updated' => 'Alteração',
        'deleted' => 'Exclusão',
        'restored' => 'Restauração',
    ];

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            ->columns([
                TextColumn::make('created_at')->label('Data/hora')->dateTime('d/m/Y H:i:s')->sortable(),
                TextColumn::make('user.name')->label('Usuário')->placeholder('Sistema')->searchable(),
                TextColumn::make('event')->label('Evento')->badge()
                    ->formatStateUsing(fn ($state) => self::EVENTOS[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'created' => 'success', 'deleted' => 'danger', default => 'warning'
                    }),
                TextColumn::make('auditable_type')->label('Registro')
                    ->formatStateUsing(fn ($state, Audit $r) => Str::headline(class_basename($state)).' #'.$r->auditable_id),
                TextColumn::make('ip_address')->label('IP')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('event')->label('Evento')->options(self::EVENTOS),
                SelectFilter::make('user_id')->label('Usuário')
                    ->options(fn () => User::orderBy('name')->pluck('name', 'id')->all())->searchable(),
                Filter::make('periodo')->schema([
                    DatePicker::make('de'), DatePicker::make('ate')->label('Até'),
                ])->query(fn ($query, array $data) => $query
                    ->when($data['de'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                    ->when($data['ate'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->recordActions([ViewAction::make()])
            ->defaultSort('created_at', 'desc');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('created_at')->label('Data/hora')->dateTime('d/m/Y H:i:s'),
            TextEntry::make('user.name')->label('Usuário')->placeholder('Sistema'),
            TextEntry::make('event')->label('Evento')->formatStateUsing(fn ($state) => self::EVENTOS[$state] ?? $state),
            TextEntry::make('ip_address')->label('IP'),
            TextEntry::make('url')->label('URL')->columnSpanFull(),
            Section::make('Alterações')->columns(2)->columnSpanFull()->schema([
                KeyValueEntry::make('old_values')->label('Antes'),
                KeyValueEntry::make('new_values')->label('Depois'),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListAuditoria::route('/')];
    }
}
