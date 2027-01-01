{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<url><loc>{{ route('home') }}</loc></url>
<url><loc>{{ route('shop') }}</loc></url>
@if ($c->hubpage_title)<url><loc>{{ route('hub') }}</loc></url>
@endif
@foreach ($categories as $cat)<url><loc>{{ route('shop', ['category' => $cat->slug]) }}</loc></url>
@endforeach
@foreach ($products as $p)<url><loc>{{ route('product', $p) }}</loc><lastmod>{{ $p->updated_at->toAtomString() }}</lastmod></url>
@endforeach
@if ($posts->isNotEmpty())<url><loc>{{ route('blog') }}</loc></url>
@endif
@foreach ($posts as $p)<url><loc>{{ route('blog.post', $p) }}</loc><lastmod>{{ $p->updated_at->toAtomString() }}</lastmod></url>
@endforeach
</urlset>
