<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale', $request->cookie('kmt_locale', config('app.locale', 'sw')));

        if (in_array($locale, ['sw', 'en'], true)) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
