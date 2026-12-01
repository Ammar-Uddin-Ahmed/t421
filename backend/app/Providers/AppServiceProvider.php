<?php

namespace App\Providers;

use App\Http\Responses\PanelLoginResponse;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LoginResponse::class, PanelLoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Views only name Alinma Pay while the live gateway is active; the sandbox is a local simulator.
        View::share('usesAlinmaGateway', config('lisan.payments.gateway') === 'alinma');
    }
}
