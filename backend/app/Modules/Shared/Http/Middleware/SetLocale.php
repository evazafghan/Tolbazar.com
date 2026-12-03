<?php

namespace App\Modules\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the response language from Accept-Language (ps-AF | fa-AF | en).
 * Falls back to the platform default (ps-AF). Sets Content-Language on the response.
 */
final class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $tag = self::negotiate($request->header('Accept-Language'));
        app()->setLocale(config('tolbazar.locales.supported')[$tag]);
        $request->attributes->set('locale_tag', $tag);

        $response = $next($request);
        $response->headers->set('Content-Language', $tag);
        $response->setVary(array_unique(array_merge($response->getVary(), ['Accept-Language'])));

        return $response;
    }

    /** Returns one of the supported tags. Matches on language prefix: "fa" and "fa-IR" → fa-AF. */
    public static function negotiate(?string $header): string
    {
        $supported = config('tolbazar.locales.supported');
        $byLang = [];
        foreach (array_keys($supported) as $tag) {
            $byLang[strtolower(explode('-', $tag)[0])] = $tag;
        }

        $candidates = [];
        foreach (explode(',', (string) $header) as $i => $part) {
            $bits = array_map('trim', explode(';', $part));
            $lang = strtolower($bits[0]);
            if ($lang === '' || $lang === '*') {
                continue;
            }
            $q = 1.0;
            foreach (array_slice($bits, 1) as $param) {
                if (str_starts_with($param, 'q=')) {
                    $q = (float) substr($param, 2);
                }
            }
            $candidates[] = [$lang, $q, $i];
        }
        usort($candidates, fn ($a, $b) => [$b[1], $a[2]] <=> [$a[1], $b[2]]);

        foreach ($candidates as [$lang]) {
            if ($lang === 'prs') { // ISO 639-3 code for Dari
                $lang = 'fa';
            }
            $prefix = explode('-', $lang)[0];
            if (isset($byLang[$prefix])) {
                return $byLang[$prefix];
            }
        }

        return config('tolbazar.locales.default');
    }
}
