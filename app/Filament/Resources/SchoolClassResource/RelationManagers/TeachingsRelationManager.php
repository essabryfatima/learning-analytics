<?php

namespace App\Filament\Resources\SchoolClassResource\RelationManagers;

use App\Enums\UserRole;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class TeachingsRelationManager extends RelationManager
{
    protected static string $relationship = 'teachings';

    protected static ?string $title = 'Modules enseignés';

    protected static ?string $modelLabel = 'enseignement';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('module_id')->label('Module')->relationship('module', 'name')->required()->preload()->searchable()
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule->where('school_class_id', $this->getOwnerRecord()->id))
                ->validationMessages(['unique' => 'Ce module est déjà enseigné dans cette classe.']),
            Forms\Components\Select::make('teacher_id')->label('Enseignant')->preload()->searchable()
                ->relationship('teacher', 'name', fn (Builder $query) => $query->where('role', UserRole::Teacher)->where('is_active', true)),
            Forms\Components\TextInput::make('planned_hours')->label('Volume horaire prévu')->numeric()->minValue(1)->maxValue(1000)->required()->suffix('h')
                ->helperText("Total sur la période de la classe. Sert au calcul du taux d'assiduité."),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['module', 'teacher']))
            ->columns([
                TextColumn::make('module.code')->label('Code'),
                TextColumn::make('module.name')->label('Module'),
                TextColumn::make('teacher.name')->label('Enseignant')->placeholder('Non affecté'),
                TextColumn::make('planned_hours')->label('Heures prévues')->suffix(' h')->alignEnd(),
            ])
            ->headerActions([Tables\Actions\CreateAction::make()])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }
}
