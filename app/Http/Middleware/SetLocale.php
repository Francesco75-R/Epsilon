<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applique la langue choisie (fr, en, de, es, zh) à chaque requête web.
 */
class SetLocale
{
    public const SUPPORTED_LOCALES = ['fr', 'en', 'de', 'es', 'zh'];

    public function handle(Request $request, Closure $next): Response
    {
        $userLocale = Auth::check() ? (Auth::user()->langue ?? null) : null;
        $locale = Session::get('locale', $userLocale ?? 'fr');

        if (!in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = 'fr';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
