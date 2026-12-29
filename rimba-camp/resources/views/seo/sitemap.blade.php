{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ url('/') }}</loc></url>
    <url><loc>{{ url('/alat') }}</loc></url>
@foreach ($kategori as $item)
    <url><loc>{{ url('/kategori/' . $item->slug) }}</loc></url>
@endforeach
@foreach ($alat as $item)
    <url><loc>{{ url('/alat/' . $item->slug) }}</loc><lastmod>{{ $item->updated_at->toDateString() }}</lastmod></url>
@endforeach
</urlset>
