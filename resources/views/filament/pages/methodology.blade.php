@php
    $fr = fn ($n) => str_replace('.', ',', (string) $n);
    $total = array_sum(array_column($config->rules, 'weight'));
@endphp
<x-filament-panels::page>
    <x-filament::section>
        <div class="la-prose">
            <h2>Ce que mesure le score</h2>
            <p>Le score va de 0 à 100. Il additionne des signaux observés dans les notes, les absences et les connexions. Il aide à repérer les étudiants à contacter ; il ne prédit pas un abandon et ne remplace pas l'avis de l'équipe pédagogique.</p>

            <h2>Calcul</h2>
            <span class="la-formula">gravité = 100 × (valeur − début) / (critique − début), bornée entre 0 et 100
score   = Σ (poids × gravité) / Σ poids</span>
            <p>Seuls les facteurs actifs et mesurables comptent. Si moins de {{ \App\Services\Risk\RiskScorer::MIN_COVERAGE }} % du poids total est mesurable, l'étudiant reste « non évalué ».</p>

            <h2>Règles en vigueur</h2>
            <div class="la-scroll">
                <table class="la-table">
                    <thead><tr><th>Facteur</th><th class="num">Poids</th><th class="num">Début</th><th class="num">Critique</th></tr></thead>
                    <tbody>
                        @foreach ($config->rules as $rule)
                            <tr>
                                <td>{{ $rule->factor->getLabel() }}</td>
                                <td class="num">{{ $rule->weight }} ({{ round(100 * $rule->weight / $total) }} %)</td>
                                <td class="num">{{ $fr($rule->start) }} {{ $rule->factor->unit() }}</td>
                                <td class="num">{{ $fr($rule->critical) }} {{ $rule->factor->unit() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <h2>Niveaux</h2>
            <ul>
                <li>Risque faible : score inférieur à {{ $config->mediumThreshold }}.</li>
                <li>Risque moyen : de {{ $config->mediumThreshold }} à moins de {{ $config->highThreshold }}.</li>
                <li>Risque élevé : à partir de {{ $config->highThreshold }}.</li>
                @if ($config->vigilanceRule)
                    <li>Un facteur au seuil critique impose au moins le niveau moyen.</li>
                @endif
            </ul>

            <h2>Indicateurs</h2>
            <ul>
                <li><strong>Moyenne</strong> : moyenne de chaque module pondérée par les coefficients des évaluations, puis par ceux des modules.</li>
                <li><strong>Assiduité</strong> : 100 × (1 − heures d'absence / heures prévues écoulées). Les absences justifiées {{ $config->countJustifiedAbsences ? 'comptent' : 'ne comptent pas' }}.</li>
                <li><strong>Régularité</strong> : part des semaines avec au moins {{ $config->minActiveDays }} jour(s) de connexion.</li>
                <li><strong>Tendance des notes</strong> : pente des notes sur 30 jours, chaque module étant comparé à lui-même. Il faut au moins 3 notes sur 21 jours.</li>
                <li><strong>Évolution des connexions</strong> : 28 derniers jours comparés aux 28 précédents, ou deux moitiés de période si elle est plus courte.</li>
                <li><strong>Inactivité</strong> : jours depuis la dernière connexion.</li>
            </ul>
            <p>Sans filtre, la période couvre les {{ $config->windowDays }} derniers jours, dans la limite des dates de cours de la classe. Les connexions ne sont pas liées à un module : le filtre par module ne les modifie pas.</p>

            <h2>Alertes</h2>
            <p>Chaque évaluation est comparée à la précédente. Une alerte signale un changement de niveau, ou une hausse d'au moins {{ $config->scoreJump }} points à niveau égal. Les évaluations passées conservent les règles appliquées à leur date.</p>
        </div>
    </x-filament::section>
</x-filament-panels::page>
