<?php

namespace App\Filament\Resources\ImportBatchResource\RelationManagers;

use App\Exports\SheetFromRows;
use App\Models\ImportError;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

class ErrorsRelationManager extends RelationManager
{
    protected static string $relationship = 'errors';

    protected static bool $isLazy = false;

    protected static ?string $title = 'Lignes rejetées';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->failed_rows > 0;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('row_number')->label('Ligne')->sortable(),
                TextColumn::make('column')->label('Colonne')->placeholder('Ligne entière'),
                TextColumn::make('value')->label('Valeur lue')->placeholder('(vide)')->wrap(),
                TextColumn::make('message')->label('Erreur')->wrap(),
            ])
            ->defaultSort('row_number')
            ->headerActions([
                Action::make('export')
                    ->label('Télécharger les erreurs')
                    ->icon('heroicon-m-arrow-down-tray')
                    ->color('gray')
                    ->action(fn () => Excel::download(new SheetFromRows(
                        'Erreurs',
                        ['Ligne', 'Colonne', 'Valeur lue', 'Erreur'],
                        $this->getOwnerRecord()->errors()->orderBy('row_number')->get()
                            ->map(fn (ImportError $e) => [$e->row_number, $e->column ?? '', $e->value ?? '', $e->message])->all(),
                    ), 'erreurs-import-'.$this->getOwnerRecord()->id.'.csv', ExcelFormat::CSV)),
            ]);
    }
}
