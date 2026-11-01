<?php

namespace App\Modules\Core\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * Route publique : tout le monde peut tenter de se connecter.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Règles de validation du login.
     *
     * Entrées : `login` (email ou téléphone) et `password`.
     * Erreurs : 422 VALIDATION_ERROR avec `errors` par champ (enveloppe unifiée).
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string'], // email ou téléphone
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Messages localisés (lang/{locale}/auth.php) : la langue est déjà fixée par SetLocale
     * quand cette méthode est appelée à la validation.
     */
    public function messages(): array
    {
        return [
            'login.required' => __('auth.login_required'),
            'password.required' => __('auth.password_required'),
        ];
    }
}
