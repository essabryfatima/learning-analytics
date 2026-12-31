<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SchoolClassResource\Pages;
use App\Filament\Resources\SchoolClassResource\RelationManagers\TeachingsRelationManager;
use App\Models\SchoolClass;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SchoolClassResource extends Resource
{
    protected static ?string $model = SchoolClass::class;

    protected static ?string $modelLabel = 'classe';

    protected static ?string $slug = 'classes';

    protected static ?string $navigationGroup = 'Administration';

    protected static ?string $navigationIcon = 'heroicon-o-building-library';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('code')->label('Code')->required()->maxLength(30)->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('name')->label('Nom')->required()->maxLength(255),
            Forms\Components\TextInput::make('level')->label('Niveau')->maxLength(50),
            Forms\Components\TextInput::make('academic_year')->label('Année universitaire')->required()
                ->regex('/^\d{4}-\d{4}$/')->placeholder('2026-2027')
                ->validationMessages(['regex' => 'Format attendu : 2026-2027.']),
            Forms\Components\DatePicker::make('starts_on')->label('Début des cours')->required(),
            Forms\Components\DatePicker::make('ends_on')->label('Fin des cours')->required()->after('starts_on')
                ->validationMessages(['after' => 'La fin doit suivre le début des cours.'])
                ->helperText('Ces dates délimitent tous les calculs de la classe.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable()->weight('medium'),
                TextColumn::make('name')->label('Nom')->searchable(),
                TextColumn::make('level')->label('Niveau'),
                TextColumn::make('students_count')->label('Étudiants')->counts('students')->alignEnd()->sortable(),
                TextColumn::make('teachings_count')->label('Modules')->counts('teachings')->alignEnd(),
                TextColumn::make('starts_on')->label('Début')->date('d/m/Y')->sortable(),
                TextColumn::make('ends_on')->label('Fin')->date('d/m/Y'),
            ])
            ->defaultSort('code')
            ->actions([
                Tables\Actions\Action::make('analyse')->label('Analyser')->icon('heroicon-m-chart-bar')
                    ->url(fn (SchoolClass $record) => route('filament.admin.pages.dashboard', ['filters' => ['school_class_id' => $record->id]])),
                Tables\Actions\EditAction::make(),
                // La base refuse la suppression d'une classe qui a des étudiants : on ne la propose pas.
                Tables\Actions\DeleteAction::make()->visible(fn (SchoolClass $record) => $record->students_count === 0),
            ]);
    }

    public static function getRelations(): array
    {
        return [TeachingsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSchoolClasses::route('/'),
            'create' => Pages\CreateSchoolClass::route('/nouvelle'),
            'edit' => Pages\EditSchoolClass::route('/{record}/modifier'),
        ];
    }
}
