@props(['article', 'featured' => false])
@php
   $initials = collect(preg_split('/\s+/', trim($article->title)))->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('');
   $excerpt = \Illuminate\Support\Str::limit($article->excerpt ?? strip_tags($article->content), $featured ? 220 : 130);
@endphp
@if ($featured)
   <article class="pl-news-featured" data-reveal>
      @if ($article->thumbnail_path)
         <div class="pl-card-media">
            <img src="{{ asset('storage/'.$article->thumbnail_path) }}" alt="{{ $article->title }}">
         </div>
      @else
         <div class="pl-card-fallback" aria-hidden="true">{{ $initials }}</div>
      @endif
      <div class="pl-news-featured-body">
         <div class="d-flex flex-wrap align-items-center gap-2">
            @if ($article->category?->name)
               <x-ui.badge variant="accent">{{ $article->category->name }}</x-ui.badge>
            @endif
            <span class="pl-meta">
               <i class="ri-calendar-line me-1" aria-hidden="true"></i>{{ $article->published_at?->format('d M Y') }}
            </span>
         </div>
         <h3 class="mb-0">
            <a href="{{ route('landing.news.show', $article->slug) }}">{{ $article->title }}</a>
         </h3>
         <p class="pl-card-text">{{ $excerpt }}</p>
         <a href="{{ route('landing.news.show', $article->slug) }}" class="pl-text-link align-self-start mt-1">
            Baca selengkapnya <i class="ri-arrow-right-line" aria-hidden="true"></i>
         </a>
      </div>
   </article>
@else
   <article class="pl-card" data-reveal>
      @if ($article->thumbnail_path)
         <div class="pl-card-media ratio-1610">
            <img src="{{ asset('storage/'.$article->thumbnail_path) }}" alt="{{ $article->title }}" loading="lazy">
         </div>
      @else
         <div class="pl-card-fallback" aria-hidden="true">{{ $initials }}</div>
      @endif
      <div class="pl-card-body">
         <div class="d-flex flex-wrap align-items-center gap-2">
            @if ($article->category?->name)
               <x-ui.badge variant="accent">{{ $article->category->name }}</x-ui.badge>
            @endif
            <span class="pl-meta">{{ $article->published_at?->format('d M Y') }}</span>
         </div>
         <h3 class="pl-card-title">
            <a href="{{ route('landing.news.show', $article->slug) }}">{{ $article->title }}</a>
         </h3>
         <p class="pl-card-text">{{ $excerpt }}</p>
         <a href="{{ route('landing.news.show', $article->slug) }}" class="pl-text-link align-self-start mt-auto">
            Baca selengkapnya <i class="ri-arrow-right-line" aria-hidden="true"></i>
         </a>
      </div>
   </article>
@endif
