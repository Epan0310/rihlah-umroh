<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED = ['id', 'en', 'ar'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale');

        if (!is_string($locale) || !in_array($locale, self::SUPPORTED, true)) {
            $locale = config('app.fallback_locale', 'id');
        }

        App::setLocale($locale);
        URL::defaults(['locale' => $locale]);

        View::share('currentLocale', $locale);
        View::share('textDirection', $locale === 'ar' ? 'rtl' : 'ltr');

        return $next($request);
    }
}