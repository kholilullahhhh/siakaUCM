@props(['value', 'label', 'suffix' => '', 'count' => null])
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
</div>
