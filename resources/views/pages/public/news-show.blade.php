@extends('layouts/landingLayout')

@section('title', $article->title)
@section('meta-description', $article->excerpt ?? \Illuminate\Support\Str::limit(strip_tags($article->content), 160))

@section('content')
   <x-landing.page-hero
      :title="$article->title"
      :subtitle="$article->excerpt"
      :items="[['label' => 'Beranda', 'url' => route('landing.home')], ['label' => 'Berita', 'url' => route('landing.news.index')], ['label' => \Illuminate\Support\Str::limit($article->title, 40)]]" />

   <section class="pl-section">
      <div class="container" style="max-width:920px;">
         <p class="pl-meta mb-4">
            <i class="ri-calendar-line me-1" aria-hidden="true"></i>{{ $article->published_at?->format('d F Y') }}
            @if ($article->category?->name)
               · {{ $article->category->name }}
            @endif
            @if ($article->author_name)
               · {{ $article->author_name }}
            @endif
         </p>
         @if ($article->thumbnail_path)
            <figure class="pl-figure">
               <img src="{{ asset('storage/'.$article->thumbnail_path) }}" alt="{{ $article->title }}">
            </figure>
         @endif
         <div class="pl-content">{!! $article->content !!}</div>
         <div class="mt-5">
            <a href="{{ route('landing.news.index') }}" class="btn-pl btn-pl-outline btn-pl-sm text-decoration-none">
               <i class="ri-arrow-left-line" aria-hidden="true"></i> Semua Berita
            </a>
         </div>
      </div>
   </section>
@endsection
