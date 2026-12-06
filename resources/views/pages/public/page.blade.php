@extends('layouts/landingLayout')

@section('title', $page->title)
@section('meta-description', \Illuminate\Support\Str::limit(strip_tags($page->content), 160))

@section('content')
   <x-landing.page-hero
      :title="$page->title"
      :subtitle="$page->subtitle"
      :items="[['label' => 'Beranda', 'url' => route('landing.home')], ['label' => $page->title]]" />

   <section class="pl-section">
      <div class="container" style="max-width:920px;">
         @if ($page->image_path)
            <figure class="pl-figure">
               <img src="{{ asset('storage/'.$page->image_path) }}" alt="{{ $page->title }}">
            </figure>
         @elseif (file_exists(public_path('assets/img/landing/profil-utama-perpustakaan.webp')))
            <figure class="pl-figure">
               <img src="{{ asset('assets/img/landing/profil-utama-perpustakaan.webp') }}" alt="Ilustrasi suasana perpustakaan">
               <figcaption class="pl-caption mt-2">Ilustrasi suasana perpustakaan · Foto “Students reading library” (CC0) via Rawpixel</figcaption>
            </figure>
         @endif
         <div class="pl-content">{!! $page->content !!}</div>
      </div>
   </section>
@endsection
