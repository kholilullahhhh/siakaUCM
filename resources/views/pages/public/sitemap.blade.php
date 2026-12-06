<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ url('/') }}</loc></url>
    <url><loc>{{ route('landing.profile') }}</loc></url>
    <url><loc>{{ route('landing.vision-mission') }}</loc></url>
    <url><loc>{{ route('landing.faculties.index') }}</loc></url>
    <url><loc>{{ route('landing.study-programs.index') }}</loc></url>
    <url><loc>{{ route('landing.organization-chart') }}</loc></url>
    <url><loc>{{ route('landing.news.index') }}</loc></url>
    <url><loc>{{ route('landing.gallery.index') }}</loc></url>
    <url><loc>{{ route('landing.facilities.index') }}</loc></url>
    <url><loc>{{ route('landing.contact') }}</loc></url>
    @foreach ($faculties as $faculty)
        <url><loc>{{ route('landing.faculties.show', $faculty->slug) }}</loc><lastmod>{{ $faculty->updated_at?->toDateString() }}</lastmod></url>
    @endforeach
    @foreach ($programs as $program)
        <url><loc>{{ route('landing.study-programs.show', $program->slug) }}</loc><lastmod>{{ $program->updated_at?->toDateString() }}</lastmod></url>
    @endforeach
    @foreach ($news as $article)
        <url><loc>{{ route('landing.news.show', $article->slug) }}</loc><lastmod>{{ $article->updated_at?->toDateString() }}</lastmod></url>
    @endforeach
</urlset>
