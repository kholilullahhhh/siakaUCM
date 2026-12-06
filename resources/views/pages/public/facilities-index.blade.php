@extends('layouts/landingLayout')

@section('title', 'Fasilitas Kampus')

@section('content')
   <x-landing.page-hero
      title="Fasilitas Kampus"
      subtitle="Fasilitas pendukung kegiatan akademik dan kemahasiswaan."
      :items="[['label' => 'Beranda', 'url' => route('landing.home')], ['label' => 'Fasilitas']]" />

   <section class="pl-section">
      <div class="container">
         @if ($facilities->isNotEmpty())
            @foreach ($facilities as $index => $facility)
               <x-landing.facility-row :facility="$facility" :reversed="$index % 2 === 1" />
            @endforeach
         @else
            <x-landing.empty-state
               title="Informasi fasilitas belum tersedia"
               message="Fasilitas yang telah terverifikasi dan dipublikasikan akan tampil di halaman ini."
               icon="ri-building-line" />
         @endif
      </div>
   </section>
@endsection
