@props(['variant' => 'info', 'icon' => null])
@php
   $icons = ['info' => 'ri-information-line', 'warning' => 'ri-alert-line', 'verification' => 'ri-shield-check-line'];
   $resolvedIcon = $icon ?? ($icons[$variant] ?? $icons['info']);
@endphp
<div {{ $attributes->merge(['class' => 'pl-alert pl-alert-'.$variant, 'role' => 'status']) }}>
   <i class="{{ $resolvedIcon }}" aria-hidden="true"></i>
   <div>{{ $slot }}</div>
</div>
