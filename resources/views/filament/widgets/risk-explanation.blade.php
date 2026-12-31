@php
    use App\Filament\Support\RiskColumns;
    $severityColor = fn (float $s) => $s >= 100 ? 'var(--la-bar-high)' : ($s > 0 ? 'var(--la-bar-mid)' : 'var(--la-bar-low)');
@endphp
<x-filament-widgets::widget>
    <div style="display:grid;gap:1.5rem">
        <x-filament::section heading="Explication du score">
            @if ($risk === null)
                <p class="la-note">Aucune analyse pour ces filtres.</p>
            @else
                <div class="la-risk">
                    <div class="la-score">
                        <div class="la-score-value"><span data-compter>{{ RiskColumns::score($risk->score) }}</span> <small>/100</small></div>
                        @if ($risk->level)
                            <x-filament::badge :color="$risk->level->getColor()" :icon="$risk->level->getIcon()">{{ $risk->level->getLabel() }}</x-filament::badge>
                            <div class="la-scale" role="img" aria-label="Score {{ $risk->score }} sur 100. Moyen à partir de {{ $config->mediumThreshold }}, élevé à partir de {{ $config->highThreshold }}.">
                                <i style="width:{{ $config->mediumThreshold }}%;background:var(--la-bar-low)"></i>
                                <i style="width:{{ $config->highThreshold - $config->mediumThreshold }}%;background:var(--la-bar-mid)"></i>
                                <i style="width:{{ 100 - $config->highThreshold }}%;background:var(--la-bar-high)"></i>
                                <b style="left:{{ $risk->score }}%"></b>
                            </div>
                            <p class="la-note">Moyen à partir de {{ $config->mediumThreshold }}, élevé à partir de {{ $config->highThreshold }}.</p>
                        @else
                            <x-filament::badge color="gray">Non évalué</x-filament::badge>
                            <p class="la-note">Moins de la moitié des règles sont mesurables avec les données disponibles.</p>
                        @endif
                        <p class="la-note">Fiabilité : {{ number_format($risk->coverage, 0, ',', ' ') }} % des règles sont mesurées.</p>
                        @if ($risk->raisedByVigilance)
                            <p class="la-note">Niveau relevé à « moyen » : un facteur a atteint son seuil critique.</p>
                        @endif
                    </div>
                    <div class="la-scroll">
                        <table class="la-table">
                            <thead>
                                <tr>
                                    <th>Facteur</th><th class="num">Mesure</th><th class="num">Début → critique</th>
                                    <th style="width:26%">Gravité</th><th class="num">Points</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($risk->factors as $factor)
                                    <tr>
                                        <td>{{ $factor->factor->getLabel() }}</td>
                                        <td class="num">{{ $factor->factor->format($factor->value) }}</td>
                                        <td class="num" style="color:var(--la-muted)">{{ str_replace('.', ',', (string) $factor->start) }} → {{ str_replace('.', ',', (string) $factor->critical) }}</td>
                                        <td>
                                            @if ($factor->isMeasured())
                                                <div class="la-meter" role="img" aria-label="Gravité {{ round($factor->severity) }} sur 100"><i style="width:{{ $factor->severity }}%;background:{{ $severityColor($factor->severity) }}"></i></div>
                                            @else
                                                <span class="la-note">Exclu du calcul</span>
                                            @endif
                                        </td>
                                        <td class="num">{{ $factor->isMeasured() ? '+'.number_format($factor->contribution, 1, ',', ' ') : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </x-filament::section>

        @if ($risk?->level && $risk->triggeredFactors())
            <x-filament::section heading="Recommandations pédagogiques" description="Une action par facteur déclenché, du plus au moins pesant dans le score">
                <ul class="la-recos">
                    @foreach ($risk->triggeredFactors() as $factor)
                        <li>
                            <x-filament::icon :icon="$factor->factor->getIcon()" />
                            <div><strong>{{ $factor->factor->getLabel() }}</strong>{{ $factor->recommendation }}</div>
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endif
    </div>
</x-filament-widgets::widget>
