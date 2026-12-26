<?php

namespace Digbly\Core\Auth\Providers;

use Digbly\Core\Auth\Models\OAuthClient;
use Digbly\Core\Auth\Models\User;
use Digbly\Core\Facades\AdminTranslation;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $root = dirname(__DIR__, 3);

        $this->loadViewsFrom($root.'/resources/auth/views', 'auth');
        $this->loadTranslationsFrom($root.'/resources/auth/lang');

        Route::middleware('web')->group(fn () => $this->loadRoutesFrom($root.'/routes/auth.php'));

        Gate::before(
            static fn (User $user): ?bool => $user->isSuperAdmin() ? true : null
        );

        // Authenticated users who hit a guest-only route (e.g. /login) are
        // sent to the admin dashboard instead of the site root.
        RedirectIfAuthenticated::redirectUsing(fn (): string => admin_url());

        $this->configurePassport();
        $this->configureEmailVerification();
        $this->configureRateLimiting();
        $this->registerAdminTranslations();
    }

    /**
     * Register the admin translation directory owned by this feature.
     */
    protected function registerAdminTranslations(): void
    {
        AdminTranslation::make('auth', fn (): array => [
            'path' => dirname(__DIR__, 3).'/resources/auth/lang',
        ]);
    }

    protected function configurePassport(): void
    {
        Passport::tokensCan([
            'profile' => 'Read the authenticated user profile',
        ]);
        Passport::useClientModel(OAuthClient::class);
        Passport::authorizationView('auth::authorize');
        Passport::tokensExpireIn(now()->addDays(2));
        Passport::refreshTokensExpireIn(now()->addDays(30));
        Passport::personalAccessTokensExpireIn(now()->addMonths(6));
        // Passport::enablePasswordGrant();
    }

    protected function configureEmailVerification(): void
    {
        // Point the email verification link at the web verification route.
        VerifyEmail::createUrlUsing(static function (object $notifiable): string {
            return URL::temporarySignedRoute(
                'verification.verify.web',
                now()->addMinutes(60),
                [
                    'id' => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ]
            );
        });

        VerifyEmail::toMailUsing(static fn (object $notifiable, string $url): MailMessage => (new MailMessage)
            ->subject('Verify your email address')
            ->line('Please click the button below to verify your email address.')
            ->action('Verify email address', $url)
            ->line('If you did not create an account, no further action is required.'));
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
        });

        // Key login attempts by email + IP so one attacker cannot lock out an
        // account for everyone, while still slowing credential stuffing.
        RateLimiter::for('login', function (Request $request) {
            $email = $request->input('email');
            $email = is_string($email) ? Str::transliterate(Str::lower($email)) : '';

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });
    }
}
