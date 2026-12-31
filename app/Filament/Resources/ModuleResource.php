<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ModuleResource\Pages;
use App\Models\Module;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ModuleResource extends Resource
{
    protected static ?string $model = Module::class;

    protected static ?string $modelLabel = 'module';

    protected static ?string $slug = 'modules';

    protected static ?string $navigationGroup = 'Administration';

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('code')->label('Code')->required()->maxLength(30)->unique(ignoreRecord: true)
                ->helperText('Code utilisé dans la colonne « module » des fichiers CSV.'),
            Forms\Components\TextInput::make('name')->label('Nom')->required()->maxLength(255),
            Forms\Components\TextInput::make('coefficient')->label('Coefficient')->numeric()->minValue(0.5)->maxValue(20)->default(1)->required()
                ->helperText('Poids du module dans la moyenne générale.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount(['grades', 'absences', 'teachings']))
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable()->weight('medium'),
                TextColumn::make('name')->label('Nom')->searchable()->sortable(),
                TextColumn::make('coefficient')->label('Coefficient')->numeric(1, ',', ' ')->alignEnd()->sortable(),
                TextColumn::make('teachings_count')->label('Classes')->alignEnd(),
                TextColumn::make('grades_count')->label('Notes')->alignEnd(),
            ])
            ->defaultSort('code')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->visible(
                    fn (Module $record) => $record->grades_count + $record->absences_count + $record->teachings_count === 0,
                ),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListModules::route('/'),
            'create' => Pages\CreateModule::route('/nouveau'),
            'edit' => Pages\EditModule::route('/{record}/modifier'),
        ];
    }
}
