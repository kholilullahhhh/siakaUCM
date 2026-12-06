@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button', 'disabled' => false, 'loading' => false])
@php
   $variantClass = match ($variant) {
       'secondary' => 'btn-pl-light',
       'ghost' => 'btn-pl-ghost',
       'outline' => 'btn-pl-outline',
       'accent' => 'btn-pl-accent',
       default => 'btn-pl-primary',
   };
   $sizeClass = match ($size) {
       'sm' => 'btn-pl-sm',
       'lg' => 'btn-pl-lg',
       default => '',
   };
   $classes = trim('btn-pl '.$variantClass.' '.$sizeClass);
   $isDisabled = $disabled || $loading;
@endphp

@if ($href && ! $isDisabled)
   <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
      @if ($loading)<i class="ri-loader-4-line pl-spinner" aria-hidden="true"></i>@endif
      {{ $slot }}
   </a>
@elseif ($href)
   <span class="{{ $classes }} disabled" aria-disabled="true" {{ $attributes->except('class') }}>
      @if ($loading)<i class="ri-loader-4-line pl-spinner" aria-hidden="true"></i>@endif
      {{ $slot }}
   </span>
@else
   <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }} @disabled($isDisabled) @if ($loading) aria-busy="true" @endif>
      @if ($loading)<i class="ri-loader-4-line pl-spinner" aria-hidden="true"></i>@endif
      {{ $slot }}
   </button>
@endif
