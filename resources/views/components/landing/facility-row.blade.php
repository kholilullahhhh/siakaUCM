@props(['facility', 'reversed' => false])
<article class="pl-facility {{ $reversed ? 'reverse' : '' }}" data-reveal>
   <div class="pl-facility-media" @if ($reversed) style="order:2" @endif>
      @if ($facility->image_path)
         <img src="{{ asset('storage/'.$facility->image_path) }}" alt="{{ $facility->name }}" loading="lazy">
      @else
         <div class="pl-card-fallback" aria-hidden="true"><i class="ri-building-line"></i></div>
      @endif
   </div>
   <div @if ($reversed) style="order:1" @endif>
      <span class="pl-eyebrow">Fasilitas Kampus</span>
      <h3 class="pl-section-title">{{ $facility->name }}</h3>
      @if ($facility->description)
         <p class="pl-card-text mb-3">{{ \Illuminate\Support\Str::limit(strip_tags($facility->description), 260) }}</p>
      @endif
      @if ($facility->location)
         <p class="pl-meta mb-0"><i class="ri-map-pin-line me-1" aria-hidden="true"></i>{{ $facility->location }}</p>
      @endif
   </div>
</article>
