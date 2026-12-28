{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
@foreach ($urls as $url)
<url>
<loc>{{ $url['url'] }}</loc>
@if ($url['changed'])
<lastmod>{{ $url['changed'] }}</lastmod>
@endif
@foreach ($url['photos'] as $photo)
<image:image><image:loc>{{ $photo }}</image:loc></image:image>
@endforeach
</url>
@endforeach
</urlset>
