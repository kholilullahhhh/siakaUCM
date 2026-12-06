@extends('layouts/landingLayout')

@section('title', 'Berita & Pengumuman')

@section('content')
   <x-landing.page-hero
      title="Berita & Pengumuman"
      subtitle="Informasi dan kabar terbaru dari lingkungan kampus."
      :items="[['label' => 'Beranda', 'url' => route('landing.home')], ['label' => 'Berita']]" />

   <section class="pl-section">
      <div class="container">
         <form method="GET" class="pl-filter-bar row g-3 align-items-end" data-reveal>
            <div class="col-md-4">
               <label class="form-label" for="newsCategory">Kategori</label>
               <select class="form-select" id="newsCategory" name="category" onchange="this.form.submit()">
                  <option value="">Semua kategori</option>
                  @foreach ($categories as $category)
                     <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>{{ $category->name }}</option>
                  @endforeach
               </select>
            </div>
         </form>

         @if ($articles->isNotEmpty())
            <div class="row g-4">
               @foreach ($articles as $article)
                  <div class="col-md-6 col-xl-4">
                     <x-landing.news-card :article="$article" />
                  </div>
               @endforeach
            </div>
         @else
            <x-landing.empty-state
               title="Belum ada berita"
               message="Berita yang dipublikasikan akan tampil di halaman ini."
               icon="ri-newspaper-line" />
         @endif
      </div>
   </section>
@endsection
