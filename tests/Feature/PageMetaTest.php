<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

/** @param array<string, mixed> $data */
function renderMeta(string $component = '<x-seo::meta />', array $data = []): string
{
    return Blade::render($component, $data);
}

beforeEach(function () {
    config()->set('seo.meta', [
        'site_name' => 'Example Site',
        'title' => 'Default title',
        'description' => 'Default description.',
        'author' => 'Sam Example',
        'image' => ['path' => 'images/og.png', 'width' => 1200, 'height' => 630, 'alt' => 'Example logo'],
    ]);
});

it('prints the site defaults, in this order', function () {
    // IndexNow's hash depends on the order, so changing it resubmits every page.
    preg_match_all('/<[^>]+>/', renderMeta(), $tags);

    expect($tags[0])->toBe([
        '<meta name="description" content="Default description.">',
        '<link rel="canonical" href="http://localhost">',
        '<meta property="og:type" content="website">',
        '<meta property="og:site_name" content="Example Site">',
        '<meta property="og:url" content="http://localhost">',
        '<meta property="og:title" content="Default title">',
        '<meta property="og:description" content="Default description.">',
        '<meta property="og:image" content="http://localhost/images/og.png">',
        '<meta property="og:image:width" content="1200">',
        '<meta property="og:image:height" content="630">',
        '<meta property="og:image:alt" content="Example logo">',
        '<meta name="twitter:card" content="summary_large_image">',
        '<meta name="twitter:title" content="Default title">',
        '<meta name="twitter:description" content="Default description.">',
        '<meta name="twitter:image" content="http://localhost/images/og.png">',
    ]);
});

it('uses what the page passes over the defaults, and escapes it once', function () {
    $html = renderMeta('<x-seo::meta :title="$title" :description="$description" />', [
        'title' => 'Tea & "cake"',
        'description' => '<b>Bold</b>',
    ]);

    expect($html)
        ->toContain('<meta property="og:title" content="Tea &amp; &quot;cake&quot;">')
        ->toContain('<meta name="twitter:title" content="Tea &amp; &quot;cake&quot;">')
        ->toContain('<meta name="description" content="&lt;b&gt;Bold&lt;/b&gt;">')
        ->not->toContain('Default');
});

it('falls back to the defaults when the page passes null', function () {
    expect(renderMeta('<x-seo::meta :title="null" :description="null" :image="null" />'))
        ->toBe(renderMeta());
});

it('leaves the query string out of the canonical link', function () {
    Route::get('/events', fn () => Blade::render('<x-seo::meta />'));

    $this->get('/events?utm_source=x')
        ->assertSee('<link rel="canonical" href="http://localhost/events">', false)
        ->assertSee('<meta property="og:url" content="http://localhost/events">', false);
});

it('points the canonical link and og:url at an address the page passes', function () {
    expect(renderMeta('<x-seo::meta canonical="https://example.test/first" />'))
        ->toContain('<link rel="canonical" href="https://example.test/first">')
        ->toContain('<meta property="og:url" content="https://example.test/first">');
});

it('does not describe a page\'s own image with the default size and alt text', function () {
    expect(renderMeta('<x-seo::meta image="photos/poster.jpg" />'))
        ->toContain('<meta property="og:image" content="http://localhost/photos/poster.jpg">')
        ->not->toContain('og:image:width')
        ->not->toContain('og:image:height')
        ->not->toContain('og:image:alt');
});

it('takes a full image address with its own size and alt text', function () {
    expect(renderMeta('<x-seo::meta image="https://cdn.test/a.jpg" :image-width="800" :image-height="600" image-alt="A poster" />'))
        ->toContain('<meta property="og:image" content="https://cdn.test/a.jpg">')
        ->toContain('<meta property="og:image:width" content="800">')
        ->toContain('<meta property="og:image:height" content="600">')
        ->toContain('<meta property="og:image:alt" content="A poster">');
});

it('marks a page with a published date as an article', function (mixed $date) {
    expect(renderMeta('<x-seo::meta :published-at="$date" />', ['date' => $date]))
        ->toContain('<meta name="author" content="Sam Example">')
        ->toContain('<meta property="og:type" content="article">')
        ->toContain('<meta property="article:published_time" content="2027-01-05T00:00:00+00:00">')
        ->not->toContain('content="website"');
})->with([
    'a date object' => fn () => new DateTimeImmutable('2027-01-05', new DateTimeZone('Europe/London')),
    'a string' => '2027-01-05T00:00:00+00:00',
]);

it('names another author when the page passes one', function () {
    expect(renderMeta('<x-seo::meta published-at="2027-01-05" author="Alex Guest" />'))
        ->toContain('<meta name="author" content="Alex Guest">')
        ->not->toContain('Sam Example');
});

it('leaves out what has no value', function () {
    config()->set('app.name', 'My App');
    config()->set('seo.meta', []);

    expect(renderMeta())
        ->toContain('<meta property="og:site_name" content="My App">')
        ->toContain('<meta property="og:title" content="My App">')
        ->toContain('<meta name="twitter:card" content="summary">')
        ->not->toContain('description')
        ->not->toContain('image')
        ->not->toContain('author');
});

it('prints structured data that cannot close its script tag', function () {
    $html = renderMeta('<x-seo::json-ld :data="$data" />', ['data' => [
        '@context' => 'https://schema.org',
        'name' => 'Café </script><script>alert(1)</script> & more',
    ]]);

    expect($html)->toContain('<script type="application/ld+json">{"@context":"https://schema.org","name":"Café \u003C/script\u003E')
        ->and(substr_count($html, '</script>'))->toBe(1);

    preg_match('/>(\{.*\})</', $html, $json);

    expect(json_decode($json[1], true)['name'])->toBe('Café </script><script>alert(1)</script> & more');
});

it('still prints structured data containing broken characters', function () {
    expect(renderMeta('<x-seo::json-ld :data="$data" />', ['data' => ['name' => "Bad \xB1 byte"]]))
        ->toContain('{"name":"Bad � byte"}');
});

it('prints nothing without structured data', function (?array $data) {
    expect(trim(renderMeta('<x-seo::json-ld :data="$data" />', ['data' => $data])))->toBe('');
})->with([null, [[]]]);
