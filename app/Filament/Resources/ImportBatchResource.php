<?php

namespace App\Filament\Resources;

use App\Enums\ImportStatus;
use App\Enums\ImportType;
use App\Filament\Resources\ImportBatchResource\Pages;
use App\Filament\Resources\ImportBatchResource\RelationManagers\ErrorsRelationManager;
use App\Models\ImportBatch;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ImportBatchResource extends Resource
{
    protected static ?string $model = ImportBatch::class;

    protected static ?string $modelLabel = 'import';

    protected static ?string $navigationLabel = 'Imports CSV';

    protected static ?string $slug = 'imports';

    protected static ?string $navigationGroup = 'Données';

    protected static ?string $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user())->with('user');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('type')->label('Type'),
                TextColumn::make('original_name')->label('Fichier')->limit(40)->searchable(),
                TextColumn::make('status')->label('Résultat')->badge(),
                TextColumn::make('created_rows')->label('Créées')->alignEnd(),
                TextColumn::make('updated_rows')->label('Mises à jour')->alignEnd(),
                TextColumn::make('failed_rows')->label('Rejetées')->alignEnd(),
                TextColumn::make('user.name')->label('Par')->placeholder('Compte supprimé'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('type')->label('Type')->options(ImportType::class),
                Tables\Filters\SelectFilter::make('status')->label('Résultat')->options(ImportStatus::class),
            ])
            ->recordUrl(fn (ImportBatch $record) => self::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('Aucun import')
            ->emptyStateDescription('Téléchargez un modèle CSV, complétez-le, puis importez-le.');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make()->columns(['default' => 2, 'lg' => 4])->schema([
                TextEntry::make('status')->label('Résultat')->badge(),
                TextEntry::make('type')->label('Type'),
                TextEntry::make('original_name')->label('Fichier'),
                TextEntry::make('created_at')->label('Date')->dateTime('d/m/Y H:i'),
                TextEntry::make('total_rows')->label('Lignes lues'),
                TextEntry::make('created_rows')->label('Créées'),
                TextEntry::make('updated_rows')->label('Mises à jour'),
                TextEntry::make('failed_rows')->label('Rejetées'),
                TextEntry::make('message')->label('Message')->columnSpanFull()->visible(fn (ImportBatch $record) => filled($record->message)),
            ]),
        ]);
    }

    public static function getRelations(): array
    {
        return [ErrorsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListImportBatches::route('/'),
            'view' => Pages\ViewImportBatch::route('/{record}'),
        ];
    }
}
