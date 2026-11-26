<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applique la langue choisie (fr, en, de, es, zh) à chaque requête web.
 */
class SetLocale
{
    public const SUPPORTED_LOCALES = ['fr', 'en', 'de', 'es', 'zh'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = null;
        if (Session::has('locale')) {
            $locale = Session::get('locale');
        } elseif (Auth::check()) {
            $locale = Auth::user()->langue ?? null;
        } elseif ($request->cookie('locale')) {
            $locale = $request->cookie('locale');
        }

        if (!is_string($locale) || !in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $preferred = $request->getPreferredLanguage(self::SUPPORTED_LOCALES);
            $locale = in_array($preferred, self::SUPPORTED_LOCALES, true) ? $preferred : 'fr';
        }

        if (!in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = 'fr';
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
