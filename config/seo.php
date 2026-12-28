<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Google Analytics
    |--------------------------------------------------------------------------
    |
    | Rendered by <x-seo::analytics /> in your layout's <head>. Nothing loads
    | unless a measurement ID is set. The gtag() function is always defined
    | (as a harmless queue) so inline click handlers that call it never throw,
    | but the Google script itself is only added when "enabled" is true.
    |
    | Even then, the visitor's browser decides last: the script is not loaded
    | when it sends a Global Privacy Control signal or when the visitor has
    | turned analytics off with <x-seo::analytics-opt-out /> (saved under
    | "opt_out_key" in localStorage).
    |
    | enabled:        null = production only. true/false to force.
    | exclude_routes: Route name patterns that are never tracked (Str::is).
    |                 Start a pattern with "!" to keep tracking routes that
    |                 another pattern would exclude.
    | mask_routes:    Route name patterns that are tracked with their route
    |                 parameters hidden, so /reset-password/abc123 is reported
    |                 as /reset-password/[hidden]. Routes using the "signed"
    |                 middleware are always masked.
    | mask_query:     Query parameters removed from the address on any page.
    |                 One whose value looks like an email address always is.
    |                 Both also apply to the page the visitor came from.
    | opt_out_key:    localStorage key holding '1' once a visitor opts out.
    | global_privacy_control: Treat a GPC signal as an opt-out.
    | gtag_config:    Parameters passed to gtag('config'). The defaults keep
    |                 Analytics to statistics only: no Google signals
    |                 (cross-device and demographics) and no ad
    |                 personalisation.
    |
    */

    'analytics' => [
        'measurement_id' => env('GOOGLE_ANALYTICS_MEASUREMENT_ID'),
        'enabled' => env('GOOGLE_ANALYTICS_ENABLED'),
        'exclude_routes' => ['admin.*'],
        'mask_routes' => ['password.*', 'verification.*'],
        'mask_query' => ['token', 'email', 'signature', 'expires', 'invite', 'code', 'state', 'session_id'],
        'opt_out_key' => 'analytics-opt-out',
        'global_privacy_control' => true,
        'gtag_config' => [
            'allow_google_signals' => false,
            'allow_ad_personalization_signals' => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Page tags
    |--------------------------------------------------------------------------
    |
    | Printed by <x-seo::meta /> in your layout's <head>. These are the site's
    | defaults: a page passes its own title, description or image to the
    | component. A tag with no value here or on the page is left out.
    |
    | site_name:   null = app.name.
    | title:       Shared when a page passes none. null = site_name.
    | author:      Named on pages with a published date.
    | image:       The picture shown when a page is shared, as a path under
    |              public/ or a full URL. 1200 by 630 pixels suits most sites
    |              that show previews. The size and alt text describe this
    |              image only, so they are left out when a page passes its own.
    |
    */

    'meta' => [
        'site_name' => null,
        'title' => null,
        'description' => null,
        'author' => null,
        'image' => [
            'path' => null,
            'width' => null,
            'height' => null,
            'alt' => null,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | IndexNow
    |--------------------------------------------------------------------------
    |
    | Active only when a key is set. See the README.
    |
    */

    'indexnow' => [
        /*
        |--------------------------------------------------------------------------
        | Enabled
        |--------------------------------------------------------------------------
        |
        | Whether indexnow:submit actually contacts the search engines. Left null,
        | it is enabled only in the production environment, so local and staging
        | copies of a site never tell Bing about URLs that are not live. Set
        | INDEXNOW_ENABLED=true/false to override.
        |
        */

        'enabled' => env('INDEXNOW_ENABLED'),

        /*
        |--------------------------------------------------------------------------
        | Key
        |--------------------------------------------------------------------------
        |
        | The IndexNow key (8-128 characters: letters, numbers and dashes) from
        | https://www.bing.com/indexnow/getstarted. It is served at
        | /{key}.txt so search engines can verify you own the host. The key is
        | public by design; it is not a secret.
        |
        */

        'key' => env('INDEXNOW_KEY'),

        /*
        |--------------------------------------------------------------------------
        | Host
        |--------------------------------------------------------------------------
        |
        | The host being submitted (no scheme). Defaults to the host of app.url.
        |
        */

        'host' => env('INDEXNOW_HOST'),

        /*
        |--------------------------------------------------------------------------
        | Endpoint
        |--------------------------------------------------------------------------
        |
        | api.indexnow.org shares each submission with every participating
        | search engine, so one request is enough.
        |
        */

        'endpoint' => env('INDEXNOW_ENDPOINT', 'https://api.indexnow.org/IndexNow'),

        /*
        |--------------------------------------------------------------------------
        | URL provider
        |--------------------------------------------------------------------------
        |
        | A class implementing GavTaylor\IndexNow\Contracts\UrlProvider. Left
        | null, the package uses gavtaylor/laravel-sitemap's route scan when that
        | package is installed, and the "urls" list below otherwise.
        |
        */

        'url_provider' => null,

        /*
        |--------------------------------------------------------------------------
        | URLs
        |--------------------------------------------------------------------------
        |
        | Absolute URLs to watch when no sitemap package is installed.
        |
        */

        'urls' => [],

        /*
        |--------------------------------------------------------------------------
        | Exclude
        |--------------------------------------------------------------------------
        |
        | URL patterns (Str::is wildcards) that are never fetched or submitted.
        |
        */

        'exclude' => [],

        /*
        |----------------------------------------------------------------------
        | Hash ignore
        |----------------------------------------------------------------------
        |
        | Regular expressions removed from a page's HTML before it is hashed,
        | for markup that changes between requests without the page really
        | changing (a random banner, a timestamp). CSRF tokens, nonces,
        | inline <svg> blocks and CSS/JS cache-busting versions (a ?v= or ?id=
        | query string, Vite's hashed build filenames) are always ignored, as
        | are the signature and CDN host of Facebook and Instagram image links,
        | the pfbid id in a Facebook post link, and any element marked with a
        | data-indexnow-ignore attribute, which is usually simpler than a
        | pattern here.
        |
        */

        'hash_ignore' => [],

        /*
        |----------------------------------------------------------------------
        | Ignore layout
        |----------------------------------------------------------------------
        |
        | Leave the site's shared layout chrome out of the hash, so changing
        | the nav, footer or analytics tags does not resubmit every page. On by
        | default. These are ignored: <header> and <footer> elements that are not
        | inside <main> or an <article> (an article's own header, with its
        | title and date, still counts), every <script> except JSON-LD
        | structured data, and every tag in <head> that search engines don't
        | read. In <head> only these count: <title>, the description, robots,
        | googlebot and bingbot meta tags, Open Graph and Twitter card meta
        | tags, canonical, alternate (hreflang), prev and next links, and
        | JSON-LD. Inline <style>, stylesheets, preloads, favicons, viewport
        | and any other layout tag are left out.
        |
        | Turn it off (INDEXNOW_IGNORE_LAYOUT=false) if your layout puts page
        | content, such as a hero with the page's <h1>, in a <header> outside
        | <main>. Switching it either way changes every page's hash, so the
        | next run of indexnow:submit resubmits every page once.
        |
        */

        'ignore_layout' => env('INDEXNOW_IGNORE_LAYOUT', true),

        /*
        |--------------------------------------------------------------------------
        | Timeout
        |--------------------------------------------------------------------------
        |
        | Seconds to wait for each page fetch and for the submission request.
        |
        */

        'timeout' => 15,

    ],

];
