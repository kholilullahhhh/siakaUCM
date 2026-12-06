@props(['title', 'subtitle' => null, 'items' => []])
<section class="pl-page-hero">
   <div class="container">
      @if (!empty($items))
         <nav class="pl-breadcrumb" aria-label="Breadcrumb">
            @foreach ($items as $index => $item)
               @if ($index > 0)
                  <span aria-hidden="true">/</span>
               @endif
               @if (!empty($item['url']))
                  <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
               @else
                  <span class="current" aria-current="page">{{ $item['label'] }}</span>
               @endif
            @endforeach
         </nav>
      @endif
      <h1>{{ $title }}</h1>
      @if ($subtitle)
         <p class="pl-lead mb-0">{{ $subtitle }}</p>
      @endif
   </div>
</section>
