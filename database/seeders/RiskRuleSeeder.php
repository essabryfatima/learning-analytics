<?php

namespace Database\Seeders;

use App\Enums\RiskFactor;
use App\Models\RiskRule;
use App\Models\RiskSetting;
use Illuminate\Database\Seeder;

/** Règles de départ. Les règles déjà modifiées par le responsable sont conservées. */
class RiskRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            [RiskFactor::Average, 30, 12, 8,
                'Proposer des exercices ciblés sur les modules les plus faibles et une séance de soutien.',
                'Organiser un entretien pédagogique cette semaine et établir un plan de remédiation par module, avec tutorat.'],
            [RiskFactor::Attendance, 25, 90, 65,
                "Échanger avec l'étudiant sur les motifs de ses absences et rappeler les règles d'assiduité.",
                "Convoquer l'étudiant avec le responsable de filière et rechercher les causes (transport, santé, travail)."],
            [RiskFactor::LoginRegularity, 15, 75, 25,
                'Fixer un rythme de travail hebdomadaire et proposer des activités courtes en ligne.',
                "Vérifier l'accès à la plateforme (compte, matériel, connexion) et accompagner la reprise en main."],
            [RiskFactor::GradeTrend, 10, -0.5, -3,
                'Revoir les dernières évaluations avec l\'étudiant pour repérer les notions non acquises.',
                'Planifier un point avec les enseignants des modules en baisse et réévaluer la charge de travail.'],
            [RiskFactor::LoginChange, 10, -20, -80,
                'Envoyer un message de relance personnalisé avec les ressources à consulter en priorité.',
                "Contacter directement l'étudiant : une chute brutale des connexions peut précéder un abandon."],
            [RiskFactor::Inactivity, 10, 7, 21,
                "Relancer l'étudiant par message et lui rappeler les échéances à venir.",
                "Appeler l'étudiant et vérifier sa situation auprès de ses enseignants."],
        ];

        foreach ($rules as [$factor, $weight, $start, $critical, $recommendation, $criticalRecommendation]) {
            RiskRule::query()->firstOrCreate(['factor' => $factor->value], [
                'weight' => $weight,
                'start_threshold' => $start,
                'critical_threshold' => $critical,
                'recommendation' => $recommendation,
                'critical_recommendation' => $criticalRecommendation,
            ]);
        }

        RiskSetting::current();
    }
}
