@if ($seo)
    <meta name="robots" content="{{ $seo->robots() }}">
    @if ($seo->description !== '')
        <meta name="description" content="{{ $seo->description }}">
        <meta property="og:description" content="{{ $seo->description }}">
    @endif
    <link rel="canonical" href="{{ $seo->canonicalUrl() }}">
    <meta property="og:title" content="{{ $seo->title }}">
    <meta property="og:type" content="{{ $seo->type }}">
    <meta property="og:url" content="{{ $seo->canonicalUrl() }}">
    <meta property="og:image" content="{{ $seo->imageUrl() }}">
    <meta name="twitter:card" content="summary_large_image">
    @foreach ($seo->jsonLd as $item)
        <script type="application/ld+json">{!! json_encode($item, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endforeach
@else
    <meta name="robots" content="noindex">
@endif
