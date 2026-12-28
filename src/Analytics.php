<?php

declare(strict_types=1);

namespace GavTaylor\Seo;

use Illuminate\Foundation\Vite;
use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Str;

/**
 * Decides whether the Google Analytics script should load for the
 * current request, and supplies the browser-side settings that decide
 * it for each visitor (their opt-out and Global Privacy Control).
 */
final class Analytics
{
    public function measurementId(): ?string
    {
        $id = config('seo.analytics.measurement_id');

        return is_string($id) && $id !== '' ? $id : null;
    }

    public function shouldTrack(): bool
    {
        if ($this->measurementId() === null) {
            return false;
        }

        $enabled = config('seo.analytics.enabled');

        if (! ($enabled ?? app()->isProduction())) {
            return false;
        }

        $route = request()->route()?->getName();

        if ($route === null) {
            return true;
        }

        $patterns = array_filter((array) config('seo.analytics.exclude_routes', []), is_string(...));
        $exceptions = array_filter($patterns, fn (string $pattern): bool => str_starts_with($pattern, '!'));

        return ! Str::is(array_diff($patterns, $exceptions), $route)
            || Str::is(array_map(fn (string $pattern): string => substr($pattern, 1), $exceptions), $route);
    }

    /**
     * Whether to record that the page was opened and nothing after that. A
     * form on a page opened from a signed link usually posts back to the
     * signed address, and Google's form tracking would report that address in
     * full, where the masking below can't reach it.
     */
    public function pageViewOnly(): bool
    {
        return request()->query('signature') !== null;
    }

    /**
     * Paths of the routes whose parameters are kept from Google, with
     * "[hidden]" standing for each segment that holds one. The browser matches
     * the page's own address and the one it came from against these.
     *
     * @return list<string>
     */
    public function maskedPaths(): array
    {
        $patterns = (array) config('seo.analytics.mask_routes', []);
        $paths = [];

        foreach (Router::getRoutes()->getRoutes() as $route) {
            if (! str_contains($route->uri(), '{') || ! in_array('GET', $route->methods(), true)) {
                continue;
            }

            $name = $route->getName();

            if (! $this->isSigned($route) && ($name === null || ! Str::is($patterns, $name))) {
                continue;
            }

            $segments = array_map(
                fn (string $segment): string => str_contains($segment, '{') ? '[hidden]' : $segment,
                explode('/', trim($route->uri(), '/')),
            );

            $paths[] = request()->getBaseUrl().'/'.implode('/', $segments);
        }

        return array_values(array_unique($paths));
    }

    /**
     * The masked paths split at each slash, for printing in the page. Search
     * engines follow text in a script that looks like a path, so a whole
     * "/reset-password/[hidden]" would be crawled and reported as an error.
     *
     * @return list<list<string>>
     */
    public function maskedPathSegments(): array
    {
        return array_map(fn (string $path): array => explode('/', $path), $this->maskedPaths());
    }

    /**
     * @return list<string>
     */
    public function maskedQuery(): array
    {
        $names = array_filter((array) config('seo.analytics.mask_query', []), is_string(...));

        return array_values(array_map(strtolower(...), $names));
    }

    private function isSigned(Route $route): bool
    {
        foreach ((array) $route->getAction('middleware') as $middleware) {
            if (is_string($middleware) && in_array(Str::before($middleware, ':'), ['signed', ValidateSignature::class], true)) {
                return true;
            }
        }

        return false;
    }

    public function optOutKey(): string
    {
        $key = config('seo.analytics.opt_out_key');

        return is_string($key) && $key !== '' ? $key : 'analytics-opt-out';
    }

    public function honoursGlobalPrivacyControl(): bool
    {
        return (bool) config('seo.analytics.global_privacy_control', true);
    }

    /**
     * @return array<string, mixed>
     */
    public function gtagConfig(): array
    {
        $config = config('seo.analytics.gtag_config', []);

        /** @var array<string, mixed> */
        return is_array($config) ? $config : [];
    }

    /**
     * The CSP nonce Laravel's Vite helper is using, so the inline scripts
     * run under a strict Content-Security-Policy without 'unsafe-inline'.
     */
    public function nonce(): ?string
    {
        if (! class_exists(Vite::class)) {
            return null;
        }

        $nonce = app(Vite::class)->cspNonce();

        return is_string($nonce) && $nonce !== '' ? $nonce : null;
    }

    /**
     * A value written into an inline <script> as a JavaScript literal, with
     * the characters that could close the script tag escaped.
     */
    public function js(mixed $value): string
    {
        if ($value === []) {
            $value = (object) [];
        }

        return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
