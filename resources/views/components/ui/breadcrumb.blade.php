@props(['items' => []])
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
