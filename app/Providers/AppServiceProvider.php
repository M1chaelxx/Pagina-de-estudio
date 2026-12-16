<?php

namespace App\Providers;

use Filament\Pages\Page;
use Filament\Tables\Table;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Tablas del panel: mismos criterios en todas.
        Table::configureUsing(fn (Table $table) => $table
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->persistSortInSession());

        // Los botones Guardar / Cancelar quedan siempre visibles en formularios largos.
        Page::stickyFormActions();
    }
}
