@props(['faculty'])
@php
   $initials = collect(preg_split('/\s+/', trim($faculty->name)))->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('');
@endphp
<article class="pl-card" data-reveal>
   @if ($faculty->image_path)
      <div class="pl-card-media ratio-43">
         <img src="{{ asset('storage/'.$faculty->image_path) }}" alt="{{ $faculty->name }}" loading="lazy">
      </div>
   @else
      <div class="pl-card-fallback" aria-hidden="true">{{ $initials }}</div>
   @endif
   <div class="pl-card-body">
      <h3 class="pl-card-title">
         <a href="{{ route('landing.faculties.show', $faculty->slug) }}">{{ $faculty->name }}</a>
      </h3>
      @if ($faculty->description)
         <p class="pl-card-text">{{ \Illuminate\Support\Str::limit(strip_tags($faculty->description), 120) }}</p>
      @endif
      @if ($faculty->dean_name && ! str_contains(strtolower($faculty->dean_name), 'belum terverifikasi'))
         <p class="pl-meta mb-0">Dekan: {{ $faculty->dean_name }}</p>
      @endif
      <p class="pl-meta mb-0 mt-auto">
         <i class="ri-school-line me-1" aria-hidden="true"></i>{{ $faculty->studyPrograms->count() }} program studi
      </p>
   </div>
</article>
