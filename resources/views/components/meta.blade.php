@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'image' => null,
    'imageWidth' => null,
    'imageHeight' => null,
    'imageAlt' => null,
    'publishedAt' => null,
    'author' => null,
])
@php
    $page = app(\GavTaylor\Seo\PageMeta::class);
    $title = $page->title($title);
    $description = $page->description($description);
    $canonical = $page->canonical($canonical);
    $image = $page->image($image, $imageWidth, $imageHeight, $imageAlt);
    $publishedAt = $page->publishedAt($publishedAt);
    $author = $page->author($author);
    $siteName = $page->siteName();
@endphp
@if ($description !== null)
    <meta name="description" content="{{ $description }}">
@endif
    <link rel="canonical" href="{{ $canonical }}">
@if ($publishedAt !== null)
@if ($author !== null)
    <meta name="author" content="{{ $author }}">
@endif
    <meta property="og:type" content="article">
    <meta property="article:published_time" content="{{ $publishedAt }}">
@else
    <meta property="og:type" content="website">
@endif
@if ($siteName !== null)
    <meta property="og:site_name" content="{{ $siteName }}">
@endif
    <meta property="og:url" content="{{ $canonical }}">
@if ($title !== null)
    <meta property="og:title" content="{{ $title }}">
@endif
@if ($description !== null)
    <meta property="og:description" content="{{ $description }}">
@endif
@if ($image !== null)
    <meta property="og:image" content="{{ $image['url'] }}">
@if ($image['width'] !== null)
    <meta property="og:image:width" content="{{ $image['width'] }}">
@endif
@if ($image['height'] !== null)
    <meta property="og:image:height" content="{{ $image['height'] }}">
@endif
@if ($image['alt'] !== null)
    <meta property="og:image:alt" content="{{ $image['alt'] }}">
@endif
@endif
    <meta name="twitter:card" content="{{ $image !== null ? 'summary_large_image' : 'summary' }}">
@if ($title !== null)
    <meta name="twitter:title" content="{{ $title }}">
@endif
@if ($description !== null)
    <meta name="twitter:description" content="{{ $description }}">
@endif
@if ($image !== null)
    <meta name="twitter:image" content="{{ $image['url'] }}">
@endif
