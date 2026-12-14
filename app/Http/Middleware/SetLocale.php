<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED_LOCALES = ['en', 'pt-BR'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale');

        if (! is_string($locale) || ! in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = $this->detectFromBrowser($request);
        }

        app()->setLocale($locale);

        return $next($request);
    }

    private function detectFromBrowser(Request $request): string
    {
        foreach ($request->getLanguages() as $lang) {
            $normalized = strtolower(str_replace('_', '-', $lang));

            if (str_starts_with($normalized, 'pt')) {
                return 'pt-BR';
            }

            if (str_starts_with($normalized, 'en')) {
                return 'en';
            }
        }

        return 'en';
    }
}
