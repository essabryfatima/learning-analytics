<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Risk\RiskEvaluationService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

Artisan::command('risk:evaluate {--date= : Date au format AAAA-MM-JJ, aujourd\'hui par défaut}', function (RiskEvaluationService $service) {
    $date = $this->option('date');

    if ($date && Validator::make(['d' => $date], ['d' => 'date_format:Y-m-d|before_or_equal:today'])->fails()) {
        $this->error('Date invalide ou future. Format attendu : AAAA-MM-JJ.');

        return 1;
    }

    $summary = $service->evaluate($date ? CarbonImmutable::parse($date) : null);
    $this->info("{$summary['students']} étudiants évalués, {$summary['alerts']} nouvelles alertes.");

    return 0;
})->purpose('Évalue le risque de tous les étudiants et déclenche les alertes');

Artisan::command('app:create-responsable', function () {
    $data = [
        'name' => $this->ask('Nom complet'),
        'email' => $this->ask('Adresse e-mail'),
        'password' => $this->secret('Mot de passe (8 caractères minimum)'),
    ];

    $validator = Validator::make($data, [
        'name' => 'required|max:255',
        'email' => 'required|email|unique:users',
        'password' => 'required|min:8',
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $message) {
            $this->error($message);
        }

        return 1;
    }

    User::query()->create($data + ['role' => UserRole::Responsable]);
    $this->info('Compte responsable créé.');

    return 0;
})->purpose('Crée le premier compte responsable pédagogique');

Schedule::command('risk:evaluate')->dailyAt('05:15');
