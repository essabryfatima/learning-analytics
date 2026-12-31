<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $modelLabel = 'utilisateur';

    protected static ?string $slug = 'utilisateurs';

    protected static ?string $navigationGroup = 'Administration';

    protected static ?string $navigationIcon = 'heroicon-o-user-circle';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        // Personne ne modifie son propre rôle ni ne se désactive : il resterait toujours un responsable.
        $isSelf = fn (?User $record) => $record?->is(auth()->user()) ?? false;

        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Nom complet')->required()->maxLength(255),
            Forms\Components\TextInput::make('email')->label('Adresse e-mail')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            Forms\Components\Select::make('role')->label('Rôle')->options(UserRole::class)->required()->disabled($isSelf),
            Forms\Components\TextInput::make('password')->label('Mot de passe')->password()->revealable()->minLength(8)->maxLength(255)
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn (?string $state) => filled($state))
                ->helperText(fn (string $operation) => $operation === 'edit' ? "Laisser vide pour conserver l'actuel." : '8 caractères minimum.'),
            Forms\Components\Toggle::make('is_active')->label('Compte actif')->default(true)->disabled($isSelf)
                ->helperText("Un compte désactivé ne peut plus accéder à l'application."),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nom')->searchable()->sortable()->weight('medium'),
                TextColumn::make('email')->label('E-mail')->searchable(),
                TextColumn::make('role')->label('Rôle')->badge(),
                TextColumn::make('teachings_count')->label('Enseignements')->counts('teachings')->alignEnd(),
                IconColumn::make('is_active')->label('Actif')->boolean(),
            ])
            ->defaultSort('name')
            ->filters([Tables\Filters\SelectFilter::make('role')->label('Rôle')->options(UserRole::class)])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/nouveau'),
            'edit' => Pages\EditUser::route('/{record}/modifier'),
        ];
    }
}
