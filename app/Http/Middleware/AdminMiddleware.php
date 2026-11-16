<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protège l'ensemble des routes /admin/* :
 * - Autorise un administrateur connecté sur le guard 'admin' (table `admin`)
 * - Autorise également un utilisateur connecté dont `profil === 'admin'` ou `is_admin == true`
 * - Redirige les visiteurs non authentifiés vers la connexion admin (ou 401 JSON)
 * - Bloque en 403 Forbidden tout utilisateur standard (client/vendeur)
 */
class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('admin')->check()) {
            return $next($request);
        }

        $user = Auth::user();
        if ($user && (strtolower((string) ($user->profil ?? '')) === 'admin' || (bool) ($user->is_admin ?? false) === true)) {
            return $next($request);
        }

        if ($user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'code' => 403,
                    'message' => 'Accès interdit. Privilèges administrateur requis.',
                ], 403);
            }

            abort(403, 'Accès interdit. Cet espace est strictement réservé aux administrateurs.');
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'status' => 'error',
                'code' => 401,
                'message' => 'Session administrateur requise. Veuillez vous connecter.',
            ], 401);
        }

        return redirect()->guest(route('admin.login'))
            ->with('error', 'Accès restreint. Veuillez vous connecter à votre espace administrateur.');
    }
}
