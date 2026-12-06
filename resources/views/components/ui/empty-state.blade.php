@props(['title' => 'Belum ada data', 'message' => null, 'icon' => 'ri-inbox-line', 'ctaUrl' => null, 'ctaLabel' => null])
<div class="pl-empty" data-reveal>
   <i class="{{ $icon }}" aria-hidden="true"></i>
   <h3 class="h5 mb-2">{{ $title }}</h3>
   @if ($message)
      <p class="mb-0">{{ $message }}</p>
   @endif
   @if ($ctaUrl && $ctaLabel)
      <x-ui.button variant="outline" size="sm" :href="$ctaUrl" class="mt-3">{{ $ctaLabel }}</x-ui.button>
   @endif
</div>
