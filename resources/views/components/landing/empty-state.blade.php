@props(['title' => 'Belum ada data', 'message' => null, 'icon' => 'ri-inbox-line'])
<div class="pl-empty" data-reveal>
   <i class="{{ $icon }}" aria-hidden="true"></i>
   <h3 class="h5 mb-2">{{ $title }}</h3>
   @if ($message)
      <p class="mb-0">{{ $message }}</p>
   @endif
</div>
