<?php

namespace App\Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Fixe la langue de la requête pour que __() localise les messages de l'API.
     *
     * Ordre : users.language (si utilisateur connecté et langue supportée), puis l'en-tête
     * Accept-Language, puis APP_LOCALE. Doit s'exécuter APRÈS le démarrage
     * de la session (statefulApi) et AVANT auth:sanctum (ordre forcé dans bootstrap/app.php),
     * pour que même les erreurs 401 soient localisées ; l'utilisateur est donc lu via la garde `web`.
     */
    public function handle(Request $request, Closure $next): Response
    {
        App::setLocale($this->resolve($request));

        return $next($request);
    }

    /**
     * Résout la langue à appliquer, toujours parmi `app.supported_locales`.
     */
    private function resolve(Request $request): string
    {
        $supported = config('app.supported_locales');

        $userLanguage = $request->user('web')?->language;
        if (in_array($userLanguage, $supported, true)) {
            return $userLanguage;
        }

        // getPreferredLanguage() renvoie le premier élément de la liste si l'en-tête est absent
        // ou sans correspondance : le défaut est donc placé en premier.
        $default = config('app.locale');
        $candidates = array_values(array_unique([$default, ...$supported]));

        return $request->getPreferredLanguage($candidates) ?? $default;
    }
}
