<?php

namespace App\Modules\Core\Http\Middleware;

use App\Modules\Core\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetTenantContext
{
    /**
     * Lit le tenant_id depuis la session et l'injecte dans le container.
     * Le trait BelongsToTenant lit app('tenant_id') sur chaque requête Eloquent.
     *
     * Doit être exécuté APRÈS auth:sanctum (la session doit être démarrée).
     *      *
     * Erreurs : 401 SESSION_EXPIRED si aucun tenant_id n'est en session.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenantId = session('tenant_id');

        if ($tenantId === null) {
            return ApiResponse::error('SESSION_EXPIRED', 'errors.session_expired', 401);
        }

        // Binding singleton — disponible dans tout le cycle de la requête
        app()->instance('tenant_id', (int) $tenantId);

        return $next($request);
    }
}
