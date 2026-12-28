@props(['data' => null])
@if ($data)
    <script type="application/ld+json">{!! app(\GavTaylor\Seo\PageMeta::class)->jsonLd($data) !!}</script>
@endif
