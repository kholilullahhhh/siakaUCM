@props(['title', 'subtitle' => null, 'items' => []])
<section class="pl-page-hero">
   <div class="container">
      @if (!empty($items))
         <x-ui.breadcrumb :items="$items" />
      @endif
      <h1>{{ $title }}</h1>
      @if ($subtitle)
         <p class="pl-lead mb-0">{{ $subtitle }}</p>
      @endif
   </div>
</section>
