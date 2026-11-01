<?php

namespace App\Modules\Core\Http\Responses;

use Illuminate\Http\JsonResponse;

/**
 * Enveloppes de réponse API (agent_instructions.md, « Format des erreurs API »).
 *
 * Le front s'appuie sur `error` (code stable), jamais sur le texte de `message`.
 */
final class ApiResponse
{
    /**
     * Réponse de succès : `{ success: true, data }` (+ `meta` si fourni, ex. pagination).
     *
     * @param  mixed  $data  Ressource, liste, ou null (action sans résultat, ex. logout).
     * @param  array<string, mixed>|null  $meta  Métadonnées (pagination…).
     * @param  int  $status  Code HTTP (200 par défaut, 201 pour une création).
     */
    public static function success(mixed $data = null, ?array $meta = null, int $status = 200): JsonResponse
    {
        $payload = [
            'success' => true,
            'data' => $data,
        ];

        if ($meta !== null) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    /**
     * Réponse d'erreur : `{ success: false, error, message }` (+ `errors` si fourni).
     *
     * @param  string  $code  Code stable en MAJUSCULES (ex. UNAUTHENTICATED).
     * @param  string  $messageKey  Clé de langue (lang/{locale}/errors.php), localisée ici.
     * @param  int  $status  Code HTTP.
     * @param  array<string, array<int, string>>|null  $errors  Erreurs par champ (validation uniquement).
     * @param  array<string, string>  $headers  En-têtes à conserver (ex. Retry-After du throttle).
     */
    public static function error(
        string $code,
        string $messageKey,
        int $status,
        ?array $errors = null,
        array $headers = [],
    ): JsonResponse {
        $payload = [
            'success' => false,
            'error' => $code,
            'message' => __($messageKey),
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status, $headers);
    }
}
