<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        $this->configureRateLimiting();
    }

    /**
     * Déclare le limiteur `login` (route POST /api/v1/auth/login).
     *
     * Clé = identifiant saisi (en minuscules) + adresse IP : un attaquant qui vise un compte est
     * bloqué sans empêcher les autres utilisateurs de se connecter. Le seuil est lu dans la
     * config À CHAQUE requête (auth.login_max_attempts), pas figé au démarrage, pour rester réglable.
     * L'entrée n'est pas encore validée à ce stade (le middleware passe avant la FormRequest) :
     * un `login` qui n'est pas une chaîne est ramené à une clé vide, donc limité par IP seule.
     * Dépassement : ThrottleRequestsException → enveloppe TOO_MANY_REQUESTS (bootstrap/app.php).
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $login = $request->input('login');
            $identifier = is_string($login) ? Str::lower($login) : '';

            return Limit::perMinute((int) config('auth.login_max_attempts'))
                ->by($identifier.'|'.$request->ip());
        });
    }
}
