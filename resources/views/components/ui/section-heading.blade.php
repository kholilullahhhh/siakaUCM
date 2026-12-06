@props(['eyebrow' => null, 'title', 'description' => null, 'url' => null, 'linkLabel' => null, 'centered' => false])
<div class="d-flex flex-wrap {{ $centered ? 'flex-column align-items-center text-center' : 'justify-content-between align-items-end' }} gap-3 mb-4" data-reveal>
   <div>
      @if ($eyebrow)
         <span class="pl-eyebrow">{{ $eyebrow }}</span>
      @endif
      <h2 class="pl-section-title mb-0">{{ $title }}</h2>
      @if ($description)
         <p class="text-muted mt-2 mb-0">{{ $description }}</p>
      @endif
   </div>
   @if ($url && $linkLabel)
      <a href="{{ $url }}" class="pl-text-link pl-section-head-link">{{ $linkLabel }} <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
   @endif
</div>
