<?php

namespace App\Filament\Resources;

use App\Enums\AlertStatus;
use App\Enums\AlertType;
use App\Enums\RiskLevel;
use App\Filament\Resources\RiskAlertResource\Pages;
use App\Models\RiskAlert;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RiskAlertResource extends Resource
{
    protected static ?string $model = RiskAlert::class;

    protected static ?string $modelLabel = 'alerte';

    protected static ?string $slug = 'alertes';

    protected static ?string $navigationGroup = 'Pilotage';

    protected static ?string $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?int $navigationSort = 3;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user())->with(['student.schoolClass', 'handler']);
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) RiskAlert::query()->visibleTo(auth()->user())->where('status', AlertStatus::New)->count() ?: null;
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return 'Alertes à traiter';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('raised_on')->label('Date')->date('d/m/Y')->sortable(),
                TextColumn::make('student.last_name')->label('Étudiant')
                    ->state(fn (RiskAlert $record) => $record->student->full_name)
                    ->description(fn (RiskAlert $record) => $record->student->schoolClass->code)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('student', fn (Builder $q) => $q
                        ->where('last_name', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('student_number', 'like', "%{$search}%")))
                    ->url(fn (RiskAlert $record) => StudentResource::getUrl('view', ['record' => $record->student])),
                TextColumn::make('type')->label('Type')->badge(),
                TextColumn::make('level')->label('Niveau')->badge()->extraAttributes(['class' => 'la-niveau'])
                    ->description(fn (RiskAlert $record) => $record->previous_level ? 'Avant : '.mb_strtolower($record->previous_level->getLabel()) : 'Premier classement'),
                TextColumn::make('score')->label('Score')->numeric(1, ',', ' ')->alignEnd()->sortable()
                    ->description(fn (RiskAlert $record) => $record->previous_score === null ? null
                        : 'Avant : '.number_format($record->previous_score, 1, ',', ' ')),
                TextColumn::make('message')->label('Motif')->wrap()->size('sm')->extraAttributes(['style' => 'min-width:12rem']),
                TextColumn::make('status')->label('Suivi')->badge()
                    ->description(fn (RiskAlert $record) => $record->handler?->name)
                    ->tooltip(fn (RiskAlert $record) => $record->follow_up_note),
            ])
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('raised_on')->orderByDesc('score'))
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label('Suivi')->options(AlertStatus::class),
                Tables\Filters\SelectFilter::make('type')->label('Type')->options(AlertType::class),
                Tables\Filters\SelectFilter::make('level')->label('Niveau')->options(RiskLevel::class),
                Tables\Filters\SelectFilter::make('class')->label('Classe')
                    ->relationship('student.schoolClass', 'code', fn (Builder $query) => $query->visibleTo(auth()->user())),
                Tables\Filters\Filter::make('period')
                    ->form([DatePicker::make('from')->label('Du'), DatePicker::make('to')->label('Au')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'], fn ($q, $d) => $q->whereDate('raised_on', '>=', $d))
                        ->when($data['to'], fn ($q, $d) => $q->whereDate('raised_on', '<=', $d))),
            ])
            ->actions(self::followUpActions())
            ->emptyStateHeading('Aucune alerte');
    }

    /** @return list<Action> partagées avec la fiche étudiant */
    public static function followUpActions(): array
    {
        return [
            Action::make('take')
                ->label('Prendre en charge')
                ->icon('heroicon-m-hand-raised')
                ->iconButton()
                ->tooltip('Prendre en charge')
                ->authorize('update')
                ->visible(fn (RiskAlert $record) => $record->status === AlertStatus::New)
                ->action(fn (RiskAlert $record) => $record->update([
                    'status' => AlertStatus::InProgress, 'handled_by' => auth()->id(), 'handled_at' => now(),
                ]))
                ->successNotificationTitle('Alerte prise en charge'),
            Action::make('close')
                ->label('Clôturer')
                ->icon('heroicon-m-check')
                ->iconButton()
                ->tooltip('Clôturer')
                ->color('gray')
                ->authorize('update')
                ->visible(fn (RiskAlert $record) => $record->status !== AlertStatus::Closed)
                ->modalSubmitActionLabel('Clôturer')
                ->form([
                    Textarea::make('follow_up_note')->label('Action menée')->required()->maxLength(1000)
                        ->helperText('Ex. : entretien du 12/11, tutorat mis en place.'),
                ])
                ->action(fn (RiskAlert $record, array $data) => $record->update([
                    'status' => AlertStatus::Closed, 'handled_by' => auth()->id(), 'handled_at' => now(),
                    'follow_up_note' => $data['follow_up_note'],
                ]))
                ->successNotificationTitle('Alerte clôturée'),
        ];
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListRiskAlerts::route('/')];
    }
}
