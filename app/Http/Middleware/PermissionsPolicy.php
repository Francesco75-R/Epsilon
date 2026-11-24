<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PermissionsPolicy
{
    /**
     * Autorise explicitement l'usage de la caméra sur l'origine courante
     * pour le scanner QR intégré (livreur & vendeur).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!$response->headers->has('Permissions-Policy')) {
            $response->headers->set('Permissions-Policy', 'camera=(self)');
        }

        return $response;
    }
}
