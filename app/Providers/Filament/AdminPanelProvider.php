<?php

namespace App\Providers\Filament;

use App\Filament\GlobalSearch\ModuleGlobalSearchProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Illuminate\Support\HtmlString;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->brandName('ilabs360')
            ->brandLogo(asset('images/Logo.png'))
            ->brandLogo(new HtmlString('
                <img
                    id="brand-logo"
                    src="' . asset('images/logo-light.png') . '"
                    alt="Logo"
                    style="height:70px"
                >

                <script>
                    (() => {
                        const logo = document.getElementById("brand-logo");

                        function updateLogo() {
                            const isDark = document.documentElement.classList.contains("dark");

                            logo.src = isDark
                                ? "' . asset('images/logo-dark.png') . '"
                                : "' . asset('images/logo-light.png') . '";
                        }

                        updateLogo();

                        new MutationObserver(updateLogo).observe(document.documentElement, {
                            attributes: true,
                            attributeFilter: ["class"],
                        });
                    })();
                </script>
            '))
            ->brandLogoHeight('4rem')
            ->favicon(asset('images/Logo.png'))
            ->id('admin')
            ->path('admin')
            ->login()
            ->globalSearch(ModuleGlobalSearchProvider::class)
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => new HtmlString(
                '<link rel="stylesheet" href="' . e(asset('css/admin/global-search.css')) . '">',
            ))
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, fn () => view('filament.mobile-global-search'))
            // ->registration()
            ->colors([
                'primary' => '#ff0000', // your custom color here
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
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
