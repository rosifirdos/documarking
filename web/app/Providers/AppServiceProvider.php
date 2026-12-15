<?php

namespace App\Providers;

use Illuminate\Foundation\Http\Middleware\TrimStrings;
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
        // Teks hasil salin-tempel membawa penanda zero-width di ujung kata;
        // jangan sampai middleware trim membuangnya saat pelacakan kebocoran.
        TrimStrings::except(['text']);
    }
}
