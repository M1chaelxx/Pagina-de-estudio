<?php

namespace App\Providers\Filament;

use App\Filament\Support\AvatarIniciales;
use Filament\Actions\Action;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->brandName('EstudioPro')
            ->defaultAvatarProvider(AvatarIniciales::class)
            ->font('ui-sans-serif, system-ui, "Segoe UI", Roboto, sans-serif', provider: LocalFontProvider::class)
            ->path('admin')
            ->colors([
                'primary' => Color::Sky,
            ])
            ->navigationGroups(['Contenido', 'Foro', 'Cobros', 'Sitio', 'Usuarios'])
            ->userMenuItems([
                Action::make('sitio')
                    ->label('Ver el sitio')
                    ->icon('heroicon-o-globe-alt')
                    ->url('/'),
                Action::make('panel')
                    ->label('Mi panel')
                    ->icon('heroicon-o-home')
                    ->url('/panel'),
            ])
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.subida-video-script'))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
