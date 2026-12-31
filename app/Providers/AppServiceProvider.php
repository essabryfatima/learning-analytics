<?php

namespace App\Providers;

use App\Services\Analytics\AnalyticsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Une instance par requête : les widgets d'une même page partagent le calcul.
        $this->app->scoped(AnalyticsService::class);
    }

    public function boot(): void
    {
        // Détecte les requêtes N+1 pendant le développement.
        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
