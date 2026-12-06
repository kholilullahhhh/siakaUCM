@props(['variant' => 'neutral', 'icon' => null])
@php $variantClass = match ($variant) { 'success' => 'pl-badge-success', 'warning' => 'pl-badge-warning', 'verification' => 'pl-badge-verification', 'accent' => 'pl-badge-accent', default => 'pl-badge-neutral' }; @endphp
<span {{ $attributes->merge(['class' => 'pl-badge '.$variantClass]) }}>
   @if ($icon)<i class="{{ $icon }}" aria-hidden="true"></i>@endif
   {{ $slot }}
</span>
