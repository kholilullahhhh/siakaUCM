@props(['eyebrow' => null, 'title', 'url' => null, 'linkLabel' => null])
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4" data-reveal>
   <div>
      @if ($eyebrow)
         <span class="pl-eyebrow">{{ $eyebrow }}</span>
      @endif
      <h2 class="pl-section-title mb-0">{{ $title }}</h2>
   </div>
   @if ($url && $linkLabel)
      <a href="{{ $url }}" class="pl-text-link pl-section-head-link">{{ $linkLabel }} <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
   @endif
</div>
