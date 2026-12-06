@props(['value' => null, 'label', 'suffix' => '', 'count' => null, 'source' => null])
@if ($value === null || $value === '')
   <div class="pl-stat" data-reveal>
      <div class="pl-stat-value">&mdash;</div>
      <span class="pl-stat-label">{{ $label }}</span>
      @if ($source)
         <x-ui.badge variant="verification" class="mt-2">{{ $source }}</x-ui.badge>
      @endif
   </div>
@else
   <div class="pl-stat" data-reveal>
      <div class="pl-stat-value">
         @if ($count !== null)
            <span data-counter-target="{{ (int) $count }}">{{ $value }}</span>
         @else
            {{ $value }}
         @endif
         @if ($suffix)
            <span class="suffix">{{ $suffix }}</span>
         @endif
      </div>
      <span class="pl-stat-label">{{ $label }}</span>
      @if ($source)
         <x-ui.badge variant="verification" class="mt-2">{{ $source }}</x-ui.badge>
      @endif
   </div>
@endif
