<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applique la langue choisie (fr, en, de, es, zh) à chaque requête web.
 */
class SetLocale
{
    public const SUPPORTED_LOCALES = ['fr', 'en', 'de', 'es', 'zh'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->hasSession() ? $request->session()->get('locale') : null;

        if (!is_string($locale) || !in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $user = $request->user() ?? Auth::guard('admin')->user();
            $locale = $user instanceof \App\Models\User ? $user->langue : null;
        }

        if (!is_string($locale) || !in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = $request->cookie('locale');
        }

        if (!is_string($locale) || !in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = 'fr';
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);

        $response = $next($request);
        if (!$response instanceof StreamedResponse && !$response instanceof BinaryFileResponse) {
            $response->headers->set('Content-Language', App::getLocale());
        }

        return $response;
    }
}
