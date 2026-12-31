@if (auth()->check() && \App\Models\SchoolClass::query()->visibleTo(auth()->user())->where('is_demo', true)->exists())
    <div class="la-banner" role="status">
        <x-heroicon-o-beaker />
        <span>Données de démonstration : les étudiants, notes, absences et connexions affichés sont fictifs.</span>
    </div>
@endif
