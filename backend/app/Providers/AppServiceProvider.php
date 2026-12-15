<?php

namespace App\Providers;

use App\Http\Responses\PanelLoginResponse;
use App\Services\AppProfile;
use App\Services\Features;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Tables\Table;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Blade;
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
        // One instance per request (and per queued job), so stored flag rows are read once.
        $this->app->scoped(Features::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Views only name Alinma Pay while the live gateway is active; the sandbox is a local simulator.
        View::share('usesAlinmaGateway', config('lisan.payments.gateway') === 'alinma');

        // @feature('live_sessions') ... @endfeature: show a link only when its server flag is on for this site.
        Blade::if('feature', fn (string $key): bool => app(Features::class)->enabled($key));
        // @chat ... @endchat: chat links only for accounts that may use chat (children need chat_for_minors, F-101).
        Blade::if('chat', fn (): bool => ! auth()->user()?->isMinor() || app(Features::class)->enabled('chat_for_minors'));

        // Every admin table lists the newest rows first, unless the resource sets its own default sort.
        Table::configureUsing(fn (Table $table): Table => $table->defaultSort(function (Builder $query): Builder {
            $model = $query->getModel();

            return $model->usesTimestamps()
                ? $query->orderByDesc($model->qualifyColumn($model->getCreatedAtColumn()))
                : $query->orderByDesc($model->getQualifiedKeyName());
        }));

        ResetPassword::toMailUsing(fn (object $notifiable, string $token): MailMessage => $this->resetMail($notifiable, $token));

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

    /** The reset email: branded for the site, in the user's language, single-use link that expires. */
    private function resetMail(object $notifiable, string $token): MailMessage
    {
        $site = (string) (app(AppProfile::class)->toArray()['name'] ?? config('app.name'));
        $minutes = (int) config('auth.passwords.users.expire', 60);
        $url = route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()]);

        return (new MailMessage)
            ->subject(__('Reset your :site password', ['site' => $site]))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('We received a request to reset the password for your :site account.', ['site' => $site]))
            ->action(__('Choose a new password'), $url)
            ->line(__('This link works once and expires in :minutes minutes.', ['minutes' => $minutes]))
            ->line(__('If you did not ask for this, you can ignore this email. Your password stays the same.'))
            ->salutation(__('The :site team', ['site' => $site]));
    }
}
