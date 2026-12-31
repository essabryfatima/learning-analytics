<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StudentResource\Pages;
use App\Models\Student;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static ?string $modelLabel = 'étudiant';

    protected static ?string $slug = 'etudiants';

    protected static ?string $navigationGroup = 'Données';

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'last_name';

    /** S'applique à la liste, à la fiche, à l'édition et à la recherche globale. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user())->with('schoolClass');
    }

    public static function getRecordTitle(?Model $record): ?string
    {
        return $record?->full_name;
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['last_name', 'first_name', 'student_number'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return ['Classe' => $record->schoolClass->code, 'Matricule' => $record->student_number];
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('student_number')->label('Matricule')->required()->maxLength(30)->unique(ignoreRecord: true),
            Forms\Components\Select::make('school_class_id')->label('Classe')->relationship('schoolClass', 'code')->required()->preload()->searchable(),
            Forms\Components\TextInput::make('last_name')->label('Nom')->required()->maxLength(100),
            Forms\Components\TextInput::make('first_name')->label('Prénom')->required()->maxLength(100),
            Forms\Components\TextInput::make('email')->label('Adresse e-mail')->email()->maxLength(255)->unique(ignoreRecord: true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('latestAssessment'))
            ->columns([
                Tables\Columns\TextColumn::make('student_number')->label('Matricule')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('last_name')->label('Nom')->searchable()->sortable()->weight('medium'),
                Tables\Columns\TextColumn::make('first_name')->label('Prénom')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('schoolClass.code')->label('Classe')->sortable(),
                Tables\Columns\TextColumn::make('latestAssessment.level')->label('Dernière évaluation')->badge()->placeholder('Non évalué')
                    ->tooltip(fn (Student $record) => $record->latestAssessment?->assessed_on->format('d/m/Y')),
            ])
            ->defaultSort('last_name')
            ->filters([
                Tables\Filters\SelectFilter::make('school_class_id')->label('Classe')
                    ->relationship('schoolClass', 'code', fn (Builder $query) => $query->visibleTo(auth()->user())),
            ])
            ->recordUrl(fn (Student $record) => self::getUrl('view', ['record' => $record]))
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->modalDescription("Les notes, absences, connexions et l'historique de risque de cet étudiant seront aussi supprimés."),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStudents::route('/'),
            'create' => Pages\CreateStudent::route('/nouveau'),
            'view' => Pages\StudentProfile::route('/{record}'),
            'edit' => Pages\EditStudent::route('/{record}/modifier'),
        ];
    }
}
