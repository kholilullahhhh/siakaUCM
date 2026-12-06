@props(['program'])
@php
   $initials = collect(preg_split('/\s+/', trim($program->name)))->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('');
   $head = $program->head_name ?? null;
   $showHead = $head && ! str_contains(strtolower($head), 'belum terverifikasi');
@endphp
<article class="pl-card" data-reveal>
   @if ($program->image_path)
      <div class="pl-card-media ratio-1610">
         <img src="{{ asset('storage/'.$program->image_path) }}" alt="{{ $program->name }}" loading="lazy">
      </div>
   @else
      <div class="pl-card-fallback" aria-hidden="true">{{ $initials }}</div>
   @endif
   <div class="pl-card-body">
      <div class="d-flex flex-wrap gap-2 align-items-center">
         @if ($program->academicLevel?->name)
            <x-ui.badge variant="accent">{{ $program->academicLevel->name }}</x-ui.badge>
         @endif
         @if ($program->accreditation)
            <x-ui.badge variant="success">Akreditasi {{ $program->accreditation }}</x-ui.badge>
         @endif
      </div>
      <h3 class="pl-card-title">
         <a href="{{ route('landing.study-programs.show', $program->slug) }}">{{ $program->name }}</a>
      </h3>
      @if ($program->description)
         <p class="pl-card-text">{{ \Illuminate\Support\Str::limit(strip_tags($program->description), 120) }}</p>
      @endif
      @if ($showHead)
         <p class="pl-meta mb-0 mt-auto">Ketua Program Studi: {{ $head }}</p>
      @endif
   </div>
</article>
