{{-- The page in plain HTML, for Google and for visitors without JavaScript. React replaces it when it starts. --}}
<main>
<h1>{{ $page['heading'] }}</h1>
@if ($page['price'] !== null)
<p>৳{{ number_format($page['price']) }} · {{ $page['in_stock'] ? 'In stock' : 'Out of stock' }}</p>
@endif
@foreach ($page['photos'] as $photo)
<img src="{{ $photo }}" alt="{{ $page['heading'] }}" loading="lazy">
@endforeach
@if (filled($page['text']))
<p>{!! nl2br(e($page['text'])) !!}</p>
@endif
@foreach ($page['sections'] as $title => $text)
<h2>{{ $title }}</h2>
<p>{{ $text }}</p>
@endforeach
@if ($page['links'])
<ul>
@foreach ($page['links'] as $path => $words)
<li><a href="{{ $path }}">{{ $words }}</a></li>
@endforeach
</ul>
@endif
</main>
<nav>
<a href="/">Home</a>
<a href="/shop">Shop</a>
@foreach ($categories as $category)
<a href="/category/{{ $category->slug }}">{{ $category->name }}</a>
@endforeach
<a href="/about">About</a>
<a href="/contact">Contact</a>
<a href="/page/faq">FAQ</a>
<a href="/page/shipping-returns">Shipping &amp; returns</a>
</nav>
