<?php

namespace App\Filament\Widgets\Student;

use App\Filament\Resources\RiskAlertResource;
use App\Models\RiskAlert;
use App\Models\Student;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Livewire\Attributes\Locked;

class StudentAlertsTable extends TableWidget
{
    #[Locked]
    public ?Student $record = null;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Historique des alertes')
            ->query(fn () => RiskAlert::query()->with('handler')->where('student_id', $this->record->id))
            ->columns([
                TextColumn::make('raised_on')->label('Date')->date('d/m/Y')->sortable(),
                TextColumn::make('type')->label('Type')->badge(),
                TextColumn::make('level')->label('Niveau')->badge()->extraAttributes(['class' => 'la-niveau']),
                TextColumn::make('status')->label('Suivi')->badge()
                    ->tooltip(fn (RiskAlert $record) => $record->follow_up_note),
            ])
            ->actions(RiskAlertResource::followUpActions())
            ->defaultSort('raised_on', 'desc')
            ->paginated([5, 10, 25])->defaultPaginationPageOption(5)
            ->emptyStateHeading('Aucune alerte pour cet étudiant');
    }
}
