@props(['items'])
@if ($items->isNotEmpty())
   <div class="pl-gallery" data-reveal>
      @foreach ($items as $item)
         <figure>
            <button type="button" data-pl-lightbox="{{ asset('storage/'.$item->image_path) }}" data-pl-caption="{{ $item->title }}" aria-label="Perbesar gambar {{ $item->title }}">
               <img src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->title }}" loading="lazy">
            </button>
            <figcaption>
               @if ($item->category?->name)
                  <span class="d-block small fw-normal">{{ $item->category->name }}</span>
               @endif
               {{ $item->title }}
            </figcaption>
         </figure>
      @endforeach
   </div>

   <dialog id="plLightbox" class="pl-lightbox" aria-label="Pratinjau galeri">
      <img src="" alt="">
      <div class="pl-lightbox-bar">
         <span data-pl-caption class="fw-semibold"></span>
         <span class="d-flex gap-2">
            <button type="button" class="btn btn-pl btn-pl-ghost btn-pl-sm" data-pl-prev aria-label="Gambar sebelumnya"><i class="ri-arrow-left-line" aria-hidden="true"></i></button>
            <button type="button" class="btn btn-pl btn-pl-ghost btn-pl-sm" data-pl-next aria-label="Gambar berikutnya"><i class="ri-arrow-right-line" aria-hidden="true"></i></button>
            <button type="button" class="btn btn-pl btn-pl-accent btn-pl-sm" data-pl-close aria-label="Tutup pratinjau"><i class="ri-close-line" aria-hidden="true"></i></button>
         </span>
      </div>
   </dialog>
@endif
