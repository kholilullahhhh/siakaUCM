@props(['interactive' => false, 'elevated' => false])
<div {{ $attributes->merge(['class' => 'pl-card'.($interactive ? ' pl-card-interactive' : '')]) }} @if ($elevated) style="box-shadow: var(--shadow-elevated)" @endif>
   {{ $slot }}
</div>
