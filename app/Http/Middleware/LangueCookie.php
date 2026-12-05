<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class LangueCookie
{
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->cookie('locale');
        if (in_array($locale, SetLocale::SUPPORTED_LOCALES, true)) {
            app()->setLocale($locale);
            Carbon::setLocale($locale);
        }

        return $next($request);
    }
}
