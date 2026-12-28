<?php

declare(strict_types=1);

namespace GavTaylor\Seo;

use DateTimeInterface;
use JsonException;

/**
 * Works out what the page tags printed by <x-seo::meta /> say: whatever the
 * page passed, else the site's defaults from `seo.meta`.
 */
final class PageMeta
{
    public function siteName(): ?string
    {
        return $this->setting('site_name') ?? $this->text(config('app.name'));
    }

    public function title(?string $title): ?string
    {
        return $this->text($title) ?? $this->setting('title') ?? $this->siteName();
    }

    public function description(?string $description): ?string
    {
        return $this->text($description) ?? $this->setting('description');
    }

    public function author(?string $author): ?string
    {
        return $this->text($author) ?? $this->setting('author');
    }

    /**
     * The page's own address without its query string, so tracking parameters
     * never make a second copy of a page.
     */
    public function canonical(?string $canonical): string
    {
        return $this->text($canonical) ?? url()->current();
    }

    /**
     * The size and alt text in `seo.meta.image` describe the default image
     * only, so a page passing its own image never inherits them.
     *
     * @return array{url: string, width: ?string, height: ?string, alt: ?string}|null
     */
    public function image(?string $image, int|string|null $width, int|string|null $height, ?string $alt): ?array
    {
        $own = $this->text($image);
        $path = $own ?? $this->setting('image.path');

        if ($path === null) {
            return null;
        }

        return [
            'url' => asset($path),
            'width' => $this->text($width) ?? ($own === null ? $this->setting('image.width') : null),
            'height' => $this->text($height) ?? ($own === null ? $this->setting('image.height') : null),
            'alt' => $this->text($alt) ?? ($own === null ? $this->setting('image.alt') : null),
        ];
    }

    public function publishedAt(DateTimeInterface|string|null $publishedAt): ?string
    {
        return $publishedAt instanceof DateTimeInterface
            ? $publishedAt->format(DateTimeInterface::ATOM)
            : $this->text($publishedAt);
    }

    /**
     * Structured data as JSON that can't close the script tag it's printed
     * in. Text with broken characters is repaired rather than failing the page.
     *
     * @param  array<array-key, mixed>  $data
     *
     * @throws JsonException
     */
    public function jsonLd(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }

    private function setting(string $key): ?string
    {
        return $this->text(config('seo.meta.'.$key));
    }

    private function text(mixed $value): ?string
    {
        return (is_string($value) || is_int($value)) && $value !== '' ? (string) $value : null;
    }
}
