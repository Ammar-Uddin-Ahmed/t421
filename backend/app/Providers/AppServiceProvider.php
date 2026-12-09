<?php

namespace App\Providers;

use App\Http\Responses\PanelLoginResponse;
use App\Services\AppProfile;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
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

        VerifyEmail::toMailUsing(fn (object $notifiable, string $url): MailMessage => $this->verificationMail($notifiable, $url));
    }

    /**
     * The confirmation email, branded for the site the person signed up on and written in their language
     * (the notification is rendered in the user's preferred locale).
     */
    private function verificationMail(object $notifiable, string $url): MailMessage
    {
        $site = (string) (app(AppProfile::class)->toArray()['name'] ?? config('app.name'));
        $minutes = (int) config('auth.verification.expire', 60);

        return (new MailMessage)
            ->subject(__('Confirm your email for :site', ['site' => $site]))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('Thank you for creating your :site account. Please confirm this is your email address.', ['site' => $site]))
            ->action(__('Confirm my email'), $url)
            ->line(__('This link expires in :minutes minutes.', ['minutes' => $minutes]))
            ->line(__('If you did not create an account, you can ignore this email.'))
            ->salutation(__('The :site team', ['site' => $site]));
    }
}
