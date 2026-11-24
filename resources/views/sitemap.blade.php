{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ route('home') }}</loc></url>
    <url><loc>{{ route('courses.index') }}</loc></url>
@foreach ($courses as $course)
    <url>
        <loc>{{ route('courses.show', $course) }}</loc>
        <lastmod>{{ $course->updated_at->toDateString() }}</lastmod>
    </url>
@endforeach
</urlset>
