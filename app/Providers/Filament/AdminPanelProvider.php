<?php

namespace App\Providers\Filament;

use App\Filament\Support\InitialsAvatarProvider;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Leandrocfe\FilamentApexCharts\FilamentApexChartsPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('')
            ->login()
            ->profile(isSimple: false)
            ->brandName('Learning Analytics')
            ->favicon(asset('favicon.svg'))
            ->font('Inter', asset('css/inter.css'), LocalFontProvider::class)
            ->maxContentWidth(MaxWidth::Full)
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups(['Pilotage', 'Données', 'Administration'])
            ->plugin(FilamentApexChartsPlugin::make())
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => new HtmlString(
                '<link rel="stylesheet" href="'.asset('css/analytics.css').'?v='.filemtime(public_path('css/analytics.css')).'">',
            ))
            // Sur mobile, le menu recouvre la page : il démarre toujours fermé.
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => new HtmlString(
                "<script>if (window.innerWidth < 1024) localStorage.setItem('isOpen', 'false')</script>",
            ))
            ->renderHook(PanelsRenderHook::CONTENT_START, fn () => view('filament.partials.demo-banner'))
            ->colors([
                'primary' => Color::Blue,
                'success' => Color::Green,
                'warning' => Color::Amber,
                'danger' => Color::Red,
                'info' => Color::Sky,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            // Nécessaire même si les pages listent leurs widgets : Livewire les retrouve ainsi par leur nom.
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
