<title>{{ $page['title'] }}</title>
<meta name="description" content="{{ $page['description'] }}">
<meta name="robots" content="{{ $page['index'] ? 'index, follow, max-image-preview:large' : 'noindex' }}">
@if ($page['canonical'])
<link rel="canonical" href="{{ $page['canonical'] }}">
<meta property="og:url" content="{{ $page['canonical'] }}">
@endif
<meta property="og:site_name" content="{{ $brand }}">
<meta property="og:locale" content="en_US">
<meta property="og:type" content="{{ $page['type'] }}">
<meta property="og:title" content="{{ $page['title'] }}">
<meta property="og:description" content="{{ $page['description'] }}">
<meta property="og:image" content="{{ $page['image'] }}">
<meta property="og:image:alt" content="{{ $page['heading'] }}">
@if ($page['price'] !== null)
<meta property="product:price:amount" content="{{ $page['price'] }}">
<meta property="product:price:currency" content="BDT">
<meta property="product:availability" content="{{ $page['in_stock'] ? 'in stock' : 'out of stock' }}">
@endif
<meta name="twitter:card" content="summary_large_image">
@if ($preload)
<link rel="preload" as="image" href="{{ $preload }}">
@endif
@if ($page['schema'])
<script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org', '@'.'graph' => $page['schema']], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endif
