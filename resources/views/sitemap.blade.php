{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach($urls as $u)
    @if(is_array($u))
        <url><loc>{{ $u['loc'] }}</loc>@if(! empty($u['lastmod']))<lastmod>{{ $u['lastmod'] }}</lastmod>@endif</url>
    @else
        <url><loc>{{ $u }}</loc></url>
    @endif
@endforeach
</urlset>
