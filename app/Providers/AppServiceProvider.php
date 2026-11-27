<?php

namespace App\Providers;

use App\Models\Barang;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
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
        Carbon::setLocale('id');
        Paginator::defaultView('pagination::tailwind');

        // Angka di menu Barang: jumlah barang yang perlu dipesan ulang (KF-06).
        View::composer('components.layouts.app', function ($view) {
            $view->with('jumlahMenipis', Barang::menipis()->count());
        });
    }
}
