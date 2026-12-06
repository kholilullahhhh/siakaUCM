@props(['path' => null, 'alt' => '', 'ratio' => null, 'eager' => false, 'fallbackText' => 'UCM'])
@php
   $exists = $path && file_exists(public_path($path));
   $altText = $alt !== '' ? $alt : 'Ilustrasi';
   $ratioClass = match ($ratio) { '43' => 'ratio-43', '1610' => 'ratio-1610', default => '' };
@endphp
@if ($exists)
   @if ($ratio)
      <div class="pl-card-media {{ $ratioClass }}" {{ $attributes->except('class') }}>
         <img src="{{ asset($path) }}" alt="{{ $altText }}" @if ($eager) fetchpriority="high" @else loading="lazy" @endif>
      </div>
   @else
      <img src="{{ asset($path) }}" alt="{{ $altText }}" @if ($eager) fetchpriority="high" @else loading="lazy" @endif {{ $attributes }}>
   @endif
@else
   <div class="pl-card-fallback {{ $ratioClass }}" role="img" aria-label="{{ $altText }}" @if ($ratio === '1610') style="aspect-ratio: 16 / 10" @endif {{ $attributes->except('class') }}>{{ $fallbackText }}</div>
@endif
