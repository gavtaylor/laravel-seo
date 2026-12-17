<?php

declare(strict_types=1);

namespace GavTaylor\Seo\IndexNow;

/**
 * Hashes a page's rendered HTML after removing the parts that change on
 * every request (CSRF tokens, nonces), that are purely decorative (inline
 * SVG, which sites often rotate at random), or that change on every asset
 * build without the content changing (CSS/JS cache-busting versions), or
 * that a third party re-signs or reissues on every fetch (Facebook and
 * Instagram image links, Facebook post ids), so an unchanged page always
 * hashes the same and is never resubmitted. Any element marked
 * `data-indexnow-ignore` is left out with everything inside it. The site's
 * shared layout chrome is left out too, unless `seo.indexnow.ignore_layout`
 * is turned off. Extra regular expressions to strip can be listed in
 * `seo.indexnow.hash_ignore`.
 */
final class ContentHasher
{
    /**
     * Elements that have no closing tag.
     *
     * @var list<string>
     */
    private const array VOID_ELEMENTS = [
        'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr',
    ];

    public function hash(string $html): string
    {
        $html = (string) preg_replace('/<meta\s+name=["\']csrf-token["\'][^>]*>/i', '', $html);
        $html = (string) preg_replace('/<input[^>]*name=["\']_token["\'][^>]*>/i', '', $html);
        $html = (string) preg_replace('/\snonce=["\'][^"\']*["\']/i', '', $html);
        $html = (string) preg_replace('/<svg\b.*?<\/svg>/is', '', $html);

        // Cache-busting on stylesheets and scripts changes every page's HTML
        // whenever the assets are rebuilt. Drop a query string on a CSS/JS
        // URL (?v={filemtime}, Laravel Mix's ?id={hash}) and the content hash
        // Vite adds to built filenames (/build/assets/app-BHt8xL2a.css).
        $html = (string) preg_replace('/(\.(?:css|js|mjs))\?[^"\'\s>]*/i', '$1', $html);
        $html = (string) preg_replace('#(/build/assets/[^"\'\s>?]+?)-[A-Za-z0-9_-]{8}(\.(?:css|js|mjs))#i', '$1$2', $html);

        // Facebook and Instagram serve images from a signed CDN link whose
        // query string is re-signed, and whose edge host can change, on
        // every fetch of the same photo. Keep only the path, so a different
        // photo still counts. A Facebook post's pfbid id is scrambled and
        // can be reissued for the same post, so drop the id itself.
        $html = (string) preg_replace('#https?://[a-z0-9.-]+\.(fbcdn\.net|cdninstagram\.com)(/[^"\'\s?<>)]*)(?:\?[^"\'\s<>)]*)?#i', '$1$2', $html);
        $html = (string) preg_replace('#(facebook\.com/[^"\'\s<>]*?pfbid)[0-9A-Za-z]+#i', '$1', $html);

        $html = $this->stripIgnoredElements($html);

        if (config('seo.indexnow.ignore_layout', true) === true) {
            $html = $this->stripLayout($html);
        }

        /** @var list<string> $ignore */
        $ignore = config('seo.indexnow.hash_ignore', []);

        foreach ($ignore as $pattern) {
            $html = (string) preg_replace($pattern, '', $html);
        }

        $html = (string) preg_replace('/\s+/', ' ', $html);

        return hash('sha256', trim($html));
    }

    /**
     * Remove every element carrying a `data-indexnow-ignore` attribute,
     * along with everything inside it, so a site can mark live counters and
     * other drifting markup in its templates instead of writing patterns.
     * Nested elements of the same tag are matched up, so the whole element
     * goes, not just up to its first inner closing tag.
     */
    private function stripIgnoredElements(string $html): string
    {
        $offset = 0;

        while (preg_match('/<([a-z][a-z0-9-]*)\b[^>]*?\sdata-indexnow-ignore(?=[\s=\/>])[^>]*>/i', $html, $open, PREG_OFFSET_CAPTURE, $offset) === 1) {
            $tag = strtolower($open[1][0]);
            $start = $open[0][1];
            $end = $start + strlen($open[0][0]);

            if (! in_array($tag, self::VOID_ELEMENTS, true) && ! str_ends_with($open[0][0], '/>')) {
                $depth = 1;
                $position = $end;

                while ($depth > 0 && preg_match('/<(\/?)'.preg_quote($tag, '/').'(?=[\s\/>])[^>]*>/i', $html, $inner, PREG_OFFSET_CAPTURE, $position) === 1) {
                    $depth += $inner[1][0] === '/' ? -1 : 1;
                    $position = $inner[0][1] + strlen($inner[0][0]);
                }

                // An element that is never closed loses only its opening tag.
                if ($depth === 0) {
                    $end = $position;
                }
            }

            $html = substr_replace($html, '', $start, $end - $start);
            $offset = $start;
        }

        return $html;
    }

    /**
     * Remove the layout's site-wide <header> and <footer> and every <script>
     * except JSON-LD structured data, so a nav, footer or analytics change
     * does not count as every page changing. A <header> or <footer> inside
     * <main> or an <article> (a post's title and date) is content, so those
     * blocks are set aside first and put back afterwards.
     */
    private function stripLayout(string $html): string
    {
        $html = (string) preg_replace('/<script\b(?![^>]*application\/ld\+json)[^>]*>.*?<\/script>/is', '', $html);

        /** @var list<string> $kept */
        $kept = [];

        $html = (string) preg_replace_callback(
            '/<(main|article)(?=[\s>]).*?<\/\1>/is',
            function (array $match) use (&$kept): string {
                $kept[] = $match[0];

                return "\x00".(count($kept) - 1)."\x00";
            },
            $html,
        );

        $html = (string) preg_replace('/<(header|footer)(?=[\s>]).*?<\/\1>/is', '', $html);

        return (string) preg_replace_callback(
            '/\x00(\d+)\x00/',
            fn (array $match): string => $kept[(int) $match[1]],
            $html,
        );
    }
}
