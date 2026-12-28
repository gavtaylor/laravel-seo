# Release Notes

## [Unreleased](https://github.com/gavtaylor/laravel-seo/compare/v0.6.2...main)

## [v0.6.2](https://github.com/gavtaylor/laravel-seo/compare/v0.6.1...v0.6.2) - 2026-12-28

### Fixed

- `<x-seo::analytics />` no longer prints the addresses it hides as whole paths such as `/reset-password/[hidden]`. Search engines followed them from the script and reported them as pages they couldn't open. What Analytics is sent hasn't changed.

## [v0.6.1](https://github.com/gavtaylor/laravel-seo/compare/v0.6.0...v0.6.1) - 2026-12-28

### Added

- `<x-seo::meta />` prints a page's description, canonical link, Open Graph tags and X card, with the site's defaults in the new `seo.meta` settings. A page with a `published-at` date is marked as an article with its author. Nothing changes until you add it to a layout.
- `<x-seo::json-ld />` prints a schema.org array as JSON-LD that can't close its own script tag.

## [v0.6.0](https://github.com/gavtaylor/laravel-seo/compare/v0.5.0...v0.6.0) - 2026-12-22

### Added

- `<x-seo::analytics />` hides the private parts of an address before Google is sent it, both for the page itself and for the page the visitor came from. Parameters of password reset, email verification and signed routes become `[hidden]` (`seo.analytics.mask_routes`), and query parameters such as `token` and `email` are removed (`seo.analytics.mask_query`). An address with nothing private in it is sent as before.
- A pattern in `seo.analytics.exclude_routes` starting with `!` is an exception to the others.

### Changed

- On a page opened from a signed link, only the page view is recorded, because Google's form tracking could report the signed address in full.

## [v0.5.0](https://github.com/gavtaylor/laravel-seo/compare/v0.4.0...v0.5.0) - 2026-12-18

### Changed

- With `seo.indexnow.ignore_layout` on (the default), `<head>` only counts towards the content hash through the tags search engines read: `<title>`, `<meta name="description|robots|googlebot|bingbot">`, Open Graph and Twitter card meta tags, `<link rel="canonical|alternate|prev|next">` and JSON-LD. Everything else in `<head>` (inline `<style>`, stylesheets, preloads, favicons, `viewport`, `theme-color`, `<meta charset>` and any new kind of layout tag) is left out, so a layout-only `<head>` edit no longer resubmits every page. With `ignore_layout` off, hashing is unchanged.
- **Upgrading changes every page's stored hash once.** To avoid resubmitting every page, re-baseline: for each URL, where the page's hash under the old rules matches `indexnow_urls`, store its hash under the new rules instead (see the README).

## [v0.4.0](https://github.com/gavtaylor/laravel-seo/compare/v0.3.0...v0.4.0) - 2026-12-17

### Added

- A `data-indexnow-ignore` attribute. IndexNow's content hash leaves out any element carrying it, with everything inside it, so live counters and other drifting markup can be marked in a template instead of matched with a `hash_ignore` pattern.

### Changed

- The content hash counts Facebook and Instagram image links (`*.fbcdn.net`, `*.cdninstagram.com`) by their path only and ignores the `pfbid` id in Facebook post links. Each fetch of the same photo can come back re-signed and from another CDN host, and Facebook can reissue a post's `pfbid`, so pages showing Facebook content were resubmitted with no real change. Pages with those links are resubmitted once on the first run after upgrading.

## [v0.3.0](https://github.com/gavtaylor/laravel-seo/compare/v0.2.0...v0.3.0) - 2026-11-16

### Added

- `<x-seo::analytics-opt-out />`, an on/off switch for a cookies page. It saves the visitor's choice in localStorage, stops the copy of Analytics already running on the page and deletes the `_ga` cookies. It takes the site's own markup as its slot and every message as an attribute.
- Both analytics components carry Laravel's Vite CSP nonce when one is set, or a `nonce` attribute, so they work under a Content-Security-Policy without `'unsafe-inline'`.

### Changed

- `<x-seo::analytics />` now loads Analytics for statistics only (`allow_google_signals` and `allow_ad_personalization_signals` off, configurable in `seo.analytics.gtag_config`), and doesn't load it at all when the browser sends Global Privacy Control (`seo.analytics.global_privacy_control`) or the visitor has opted out (`seo.analytics.opt_out_key`). Existing layouts need no change to get this.
- The Google script is now added by the inline script after those checks, not by a static `<script async src>` tag. A site with a Content-Security-Policy needs to let the inline script run (see the README).

## [v0.2.0](https://github.com/gavtaylor/laravel-seo/compare/v0.1.3...v0.2.0) - 2026-11-11

### Changed

- The IndexNow content hash now leaves out a site's shared layout chrome: `<header>` and `<footer>` elements outside `<main>` and `<article>`, and every `<script>` except JSON-LD. A nav, footer or analytics change no longer resubmits every page. Controlled by the new `seo.indexnow.ignore_layout` setting (`INDEXNOW_IGNORE_LAYOUT`), which is on by default.
- **Upgrading resubmits every page once**: the first `indexnow:submit` after upgrading sees every page as changed, because the stored hashes were made under the old rules.
- If your layout puts page content in a `<header>` outside `<main>` (a hero with the page's `<h1>`, say), set `INDEXNOW_IGNORE_LAYOUT=false` so changes to it still count. Turning it off also resubmits every page once.
