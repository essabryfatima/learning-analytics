<?php

namespace Database\Seeders;

use App\Enums\AlertStatus;
use App\Enums\UserRole;
use App\Models\Module;
use App\Models\RiskAlert;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Risk\RiskEvaluationService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Semestre fictif : chaque étudiant suit un profil de comportement, d'où sont tirées notes,
 * absences et connexions. Les scores ne sont jamais écrits ici : ils sont calculés par le
 * moteur réel, semaine après semaine. Tirages reproductibles (graine fixe).
 */
class DemoSeeder extends Seeder
{
    private const WEEKS = 14;

    /** poids, niveau, dérive/mois, absence début → fin, connexions/semaine début → fin */
    private const PROFILES = [
        'excellent' => [18, 16.0, 0.2, 0.01, 0.02, 5.0, 5.0],
        'regulier' => [32, 13.3, 0.0, 0.04, 0.05, 4.2, 4.0],
        'moyen' => [18, 11.4, -0.1, 0.07, 0.09, 3.2, 3.0],
        'en_baisse' => [10, 14.2, -2.1, 0.05, 0.20, 4.2, 1.6],
        'absenteiste' => [7, 10.6, -0.4, 0.24, 0.34, 2.8, 2.0],
        'hors_ligne' => [5, 12.4, 0.0, 0.05, 0.08, 1.2, 0.5],
        'decrochage' => [6, 10.4, -2.4, 0.15, 0.65, 3.2, 0.0],
        'en_progres' => [4, 8.4, 1.9, 0.15, 0.03, 1.8, 4.5],
    ];

    private const FIRST_NAMES = ['Yassine', 'Salma', 'Omar', 'Hiba', 'Mehdi', 'Imane', 'Anas', 'Nour', 'Hamza', 'Kenza',
        'Ayoub', 'Chaimae', 'Ismail', 'Ghita', 'Reda', 'Meryem', 'Zakaria', 'Asmae', 'Bilal', 'Soukaina', 'Adam', 'Lina',
        'Othmane', 'Rania', 'Walid', 'Houda', 'Youssef', 'Dounia'];

    private const LAST_NAMES = ['Alaoui', 'Benali', 'Cherkaoui', 'Daoudi', 'El Amrani', 'Fassi', 'Guessous', 'Haddad',
        'Idrissi', 'Jabri', 'Kabbaj', 'Lahlou', 'Mansouri', 'Naciri', 'Ouazzani', 'Rachidi', 'Sabri', 'Tahiri', 'Zerouali',
        'Berrada', 'Chraibi', 'Bouzidi', 'Hilali', 'Skalli', 'Ziani', 'Mernissi', 'Tazi'];

    public function run(): void
    {
        if (app()->isProduction() || SchoolClass::query()->exists()) {
            throw new RuntimeException('La base contient déjà des classes. Lancez d\'abord : php artisan migrate:fresh --seed');
        }

        mt_srand(2026);
        $this->call(RiskRuleSeeder::class);

        $today = CarbonImmutable::today();
        $start = $today->subWeeks(self::WEEKS)->startOfWeek();

        User::query()->create(['name' => 'Nadia Benjelloun', 'email' => 'responsable@demo.test', 'password' => 'password', 'role' => UserRole::Responsable]);
        $teachers = collect(['Karim Lamrani' => 'enseignant', 'Samira Ouali' => 'enseignant2', 'Hicham Bakkali' => 'enseignant3'])
            ->map(fn (string $login, string $name) => User::query()->create([
                'name' => $name, 'email' => "{$login}@demo.test", 'password' => 'password', 'role' => UserRole::Teacher,
            ]))->values();

        $modules = collect([
            ['ALGO', 'Algorithmique et structures de données', 3], ['WEB', 'Développement web', 3],
            ['BDD', 'Bases de données', 2], ['RES', 'Réseaux et systèmes', 2],
            ['MATH', 'Mathématiques appliquées', 2], ['ANG', 'Anglais professionnel', 1],
        ])->map(fn (array $m) => Module::query()->create(['code' => $m[0], 'name' => $m[1], 'coefficient' => $m[2]]));

        // Difficulté relative par classe et enseignants par module (indices).
        $classes = [
            ['DEV-1A', 'Développement digital 1re année', '1re année', 0.0, [0, 0, 1, 1, 2, 2]],
            ['DEV-1B', 'Développement digital 1re année B', '1re année', -1.0, [0, 1, 1, 2, 2, 2]],
            ['DEV-2A', 'Développement digital 2e année', '2e année', 0.5, [1, 0, 1, 2, 2, 2]],
            ['RES-2A', 'Réseaux et cybersécurité 2e année', '2e année', -0.4, [1, 1, 1, 2, 2, 2]],
        ];
        $year = $start->month >= 8 ? $start->year : $start->year - 1;
        $counter = 0;

        foreach ($classes as [$code, $name, $level, $shift, $assignment]) {
            $class = SchoolClass::query()->create([
                'code' => $code, 'name' => $name, 'level' => $level, 'academic_year' => $year.'-'.($year + 1),
                'starts_on' => $start, 'ends_on' => $start->addWeeks(18)->subDay(), 'is_demo' => true,
            ]);

            foreach ($modules as $i => $module) {
                // Une séance hebdomadaire de 3 h (2 h en anglais) pendant 18 semaines.
                $class->teachings()->create([
                    'module_id' => $module->id, 'teacher_id' => $teachers[$assignment[$i]]->id,
                    'planned_hours' => 18 * $this->sessionHours($module),
                ]);
            }

            for ($i = 0; $i < 28; $i++) {
                $counter++;
                $first = self::FIRST_NAMES[($i * 5 + $counter) % count(self::FIRST_NAMES)];
                $last = self::LAST_NAMES[($counter * 7) % count(self::LAST_NAMES)];
                $student = Student::query()->create([
                    'student_number' => sprintf('D%04d', $counter), 'first_name' => $first, 'last_name' => $last,
                    'email' => sprintf('d%04d@etu.demo.test', $counter), 'school_class_id' => $class->id,
                ]);
                $this->simulate($student, $this->drawProfile(), $shift, $modules->all(), $start, $today);
            }
        }

        // Le risque est évalué chaque semaine, comme il l'aurait été pendant le semestre.
        $service = app(RiskEvaluationService::class);

        for ($date = $today->subWeeks(self::WEEKS - 5); $date->lte($today); $date = $date->addWeek()) {
            $service->evaluate($date);
        }

        $this->handleOldAlerts($teachers->first(), $today);
        $this->writeSampleFiles($today);
    }

    private function simulate(Student $student, array $profile, float $shift, array $modules, CarbonImmutable $start, CarbonImmutable $today): void
    {
        [, $level, $drift, $absenceStart, $absenceEnd, $loginStart, $loginEnd] = $profile;
        $level += $shift + $this->noise(0.8);
        $now = now();
        $grades = $absences = $logins = [];

        foreach ($modules as $m => $module) {
            $affinity = $this->noise(1.1);

            foreach ([[3, 'Contrôle 1', 1], [6, 'TP noté', 1], [9, 'Contrôle 2', 2], [12, 'Projet', 2]] as [$week, $label, $coefficient]) {
                $date = $start->addWeeks($week)->addDays($m % 5);

                if ($date->lte($today)) {
                    $score = $level + $affinity + $drift * $week * 7 / 30 + $this->noise(1.2);
                    $grades[] = [
                        'student_id' => $student->id, 'module_id' => $module->id, 'label' => $label,
                        'score' => round(min(19.5, max(1, $score)) * 4) / 4, 'coefficient' => $coefficient,
                        'graded_on' => $date->toDateString(), 'created_at' => $now, 'updated_at' => $now,
                    ];
                }
            }

            for ($week = 0; $week <= self::WEEKS; $week++) {
                $date = $start->addWeeks($week)->addDays($m % 5);
                $probability = $absenceStart + ($absenceEnd - $absenceStart) * $week / self::WEEKS;

                if ($date->lte($today) && $this->chance($probability)) {
                    $absences[] = [
                        'student_id' => $student->id, 'module_id' => $module->id, 'absent_on' => $date->toDateString(),
                        'hours' => $this->sessionHours($module), 'is_justified' => $this->chance(0.3),
                        'created_at' => $now, 'updated_at' => $now,
                    ];
                }
            }
        }

        for ($week = 0; $week <= self::WEEKS; $week++) {
            $expected = $loginStart + ($loginEnd - $loginStart) * $week / self::WEEKS;
            $sessions = max(0, (int) round($expected + $this->noise(0.7)));

            foreach ($this->pickDays($sessions) as $day) {
                $date = $start->addWeeks($week)->addDays($day)->setTime(mt_rand(8, 21), mt_rand(0, 59));

                if ($date->lt($today)) {
                    $logins[] = [
                        'student_id' => $student->id, 'logged_in_at' => $date->toDateTimeString(),
                        'duration_minutes' => mt_rand(8, 95), 'created_at' => $now, 'updated_at' => $now,
                    ];
                }
            }
        }

        DB::table('grades')->insert($grades);
        DB::table('absences')->insert($absences);
        DB::table('platform_logins')->insert($logins);
    }

    private function handleOldAlerts(User $teacher, CarbonImmutable $today): void
    {
        $notes = ['Entretien réalisé, plan de travail établi avec l\'étudiant.', 'Tutorat mis en place deux fois par semaine.',
            'Difficultés de transport signalées, solution trouvée avec l\'administration.'];

        foreach (RiskAlert::query()->where('raised_on', '<', $today->subWeeks(3))->orderBy('id')->get() as $i => $alert) {
            $closed = $i % 3 !== 0;
            $alert->update([
                'status' => $closed ? AlertStatus::Closed : AlertStatus::InProgress,
                'handled_by' => $teacher->id,
                'handled_at' => $alert->raised_on->addDays(2)->setTime(11, 0),
                'follow_up_note' => $closed ? $notes[$i % 3] : null,
            ]);
        }
    }

    /** Fichiers à importer pendant la démonstration, cohérents avec les étudiants créés. */
    private function writeSampleFiles(CarbonImmutable $today): void
    {
        $directory = storage_path('app/demo');
        File::ensureDirectoryExists($directory);
        $students = Student::query()->orderBy('id')->limit(28)->pluck('student_number');
        $date = $today->subDay()->format('d/m/Y');
        $score = fn () => str_replace('.', ',', (string) (mt_rand(16, 72) / 4));

        $files = [
            'notes_valides.csv' => ['matricule;module;evaluation;note;coefficient;date',
                ...$students->map(fn ($n) => "{$n};ALGO;Quiz de synthèse;{$score()};1;{$date}")],
            'absences_valides.csv' => ['matricule;module;date;heures;justifiee',
                ...$students->take(6)->map(fn ($n, $i) => "{$n};WEB;{$date};3;".($i % 2 ? 'oui' : 'non'))],
            'connexions_valides.csv' => ['matricule;date_connexion;duree_minutes',
                ...$students->take(20)->map(fn ($n) => sprintf('%s;%s %02d:%02d;%d', $n, $date, mt_rand(8, 21), mt_rand(0, 59), mt_rand(10, 90)))],
            'notes_avec_erreurs.csv' => ['matricule;module;evaluation;note;coefficient;date',
                "{$students[0]};WEB;Quiz de synthèse;13,5;1;{$date}",
                "D9999;WEB;Quiz de synthèse;12;1;{$date}",
                "{$students[1]};WEB;Quiz de synthèse;24;1;{$date}",
                "{$students[2]};PHY;Quiz de synthèse;11;1;{$date}",
                "{$students[3]};WEB;Quiz de synthèse;abc;1;31/02/2026",
                "{$students[0]};WEB;Quiz de synthèse;15;1;{$date}",
                "{$students[4]};WEB;;10;1;{$date}"],
        ];

        foreach ($files as $name => $lines) {
            File::put("{$directory}/{$name}", "\u{FEFF}".implode("\r\n", $lines)."\r\n");
        }
    }

    private function sessionHours(Module $module): int
    {
        return $module->code === 'ANG' ? 2 : 3;
    }

    private function drawProfile(): array
    {
        $draw = mt_rand(1, array_sum(array_column(self::PROFILES, 0)));

        foreach (self::PROFILES as $profile) {
            $draw -= $profile[0];

            if ($draw <= 0) {
                return $profile;
            }
        }

        return self::PROFILES['regulier'];
    }

    /** @return list<int> jours distincts de la semaine */
    private function pickDays(int $count): array
    {
        $days = [];

        while (count($days) < min(7, $count)) {
            $days[mt_rand(0, 6)] = true;
        }

        return array_keys($days);
    }

    private function chance(float $probability): bool
    {
        return mt_rand() / mt_getrandmax() < $probability;
    }

    /** Bruit gaussien (Box-Muller). */
    private function noise(float $deviation): float
    {
        $u = max(1e-9, mt_rand() / mt_getrandmax());

        return $deviation * sqrt(-2 * log($u)) * cos(2 * M_PI * mt_rand() / mt_getrandmax());
    }
}
