<?php

namespace App\Filament\Support;

use App\Models\Module;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Analytics\AnalyticsFilters;
use App\Services\Analytics\AnalyticsService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Get;
use Filament\Forms\Set;

/** Champs de filtre partagés. Les listes se limitent au périmètre de l'utilisateur connecté. */
class AnalyticsFilterFields
{
    public static function schoolClass(): Select
    {
        return Select::make('school_class_id')
            ->label('Classe')
            ->placeholder('Toutes')
            ->options(fn () => SchoolClass::query()->visibleTo(self::user())->orderBy('code')->pluck('code', 'id'))
            ->live()
            ->afterStateUpdated(fn (Set $set) => $set('student_id', null));
    }

    public static function module(): Select
    {
        return Select::make('module_id')
            ->label('Module')
            ->placeholder('Tous')
            ->options(fn () => Module::query()->visibleTo(self::user())->orderBy('name')->pluck('name', 'id'))
            ->live();
    }

    public static function student(): Select
    {
        return Select::make('student_id')
            ->label('Étudiant')
            ->placeholder('Tous')
            ->searchable()
            ->getSearchResultsUsing(fn (string $search, Get $get) => Student::query()
                ->visibleTo(self::user())
                ->when($get('school_class_id'), fn ($q, $id) => $q->where('school_class_id', $id))
                ->where(fn ($q) => $q
                    ->whereRaw("CONCAT(last_name, ' ', first_name) LIKE ?", ["%{$search}%"])
                    ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"])
                    ->orWhere('student_number', 'like', "%{$search}%"))
                ->orderBy('last_name')->limit(30)->get()
                ->mapWithKeys(fn (Student $s) => [$s->id => "{$s->full_name} ({$s->student_number})"])->all())
            ->getOptionLabelUsing(fn ($value) => Student::query()->visibleTo(self::user())->find($value)?->full_name)
            ->live();
    }

    /** @return array{0: DatePicker, 1: DatePicker} */
    public static function period(): array
    {
        return [
            DatePicker::make('from')->label('Du')->maxDate(fn (Get $get) => $get('to') ?: today())->live(onBlur: true),
            DatePicker::make('to')->label('Au')->maxDate(today())->live(onBlur: true),
        ];
    }

    public static function all(): array
    {
        return [self::schoolClass(), self::module(), self::student(), ...self::period()];
    }

    /** Rappelle la période réellement analysée, y compris quand aucune date n'est choisie. */
    public static function periodLabel(?array $filters): string
    {
        $context = AnalyticsFilters::fromArray($filters)->context(app(AnalyticsService::class)->config()->windowDays);

        return "Période analysée : du {$context->from->format('d/m/Y')} au {$context->to->format('d/m/Y')}";
    }

    private static function user(): User
    {
        return auth()->user();
    }
}
