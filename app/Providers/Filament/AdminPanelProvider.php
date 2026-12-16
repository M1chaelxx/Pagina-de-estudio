<?php

namespace App\Providers\Filament;

use App\Filament\Support\AvatarIniciales;
use App\Filament\Widgets\Atencion;
use App\Filament\Widgets\Bienvenida;
use App\Filament\Widgets\CobradoPorMes;
use App\Filament\Widgets\Contenido;
use App\Filament\Widgets\NuevosAlumnos;
use App\Filament\Widgets\PreguntasPendientes;
use App\Filament\Widgets\Resumen;
use App\Filament\Widgets\UltimosPagos;
use Filament\Actions\Action;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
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
            ->brandLogo(fn () => view('filament.marca'))
            ->brandLogoHeight('1.9rem')
            ->defaultAvatarProvider(AvatarIniciales::class)
            ->font('ui-sans-serif, system-ui, "Segoe UI", Roboto, sans-serif', provider: LocalFontProvider::class)
            ->path('admin')
            ->colors([
                'primary' => Color::Sky,
                'gray' => Color::Slate,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'info' => Color::Blue,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->unsavedChangesAlerts()
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->globalSearchDebounce('400ms')
            ->navigationGroups([
                NavigationGroup::make('Contenido'),
                NavigationGroup::make('Foro'),
                NavigationGroup::make('Cobros')->collapsed(),
                NavigationGroup::make('Sitio')->collapsed(),
                NavigationGroup::make('Usuarios')->collapsed(),
            ])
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
            ->widgets([
                Bienvenida::class,
                Atencion::class,
                Resumen::class,
                NuevosAlumnos::class,
                CobradoPorMes::class,
                Contenido::class,
                PreguntasPendientes::class,
                UltimosPagos::class,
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
