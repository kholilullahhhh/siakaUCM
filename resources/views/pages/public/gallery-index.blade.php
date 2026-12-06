@extends('layouts/landingLayout')

@section('title', 'Galeri')

@section('content')
   <x-landing.page-hero
      title="Galeri Universitas"
      subtitle="Dokumentasi kegiatan dan suasana kampus."
      :items="[['label' => 'Beranda', 'url' => route('landing.home')], ['label' => 'Galeri']]" />

   <section class="pl-section">
      <div class="container">
         <form method="GET" class="pl-filter-bar row g-3 align-items-end" data-reveal>
            <div class="col-md-4">
               <label class="form-label" for="galleryCategory">Kategori</label>
               <select class="form-select" id="galleryCategory" name="category" onchange="this.form.submit()">
                  <option value="">Semua kategori</option>
                  @foreach ($categories as $category)
                     <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>{{ $category->name }}</option>
                  @endforeach
               </select>
            </div>
         </form>

         @if ($items->isNotEmpty())
            <x-landing.gallery-grid :items="$items" />
         @else
            <x-landing.empty-state
               title="Galeri belum tersedia"
               message="Dokumentasi yang dipublikasikan akan tampil di halaman ini."
               icon="ri-gallery-line" />
         @endif
      </div>
   </section>
@endsection
