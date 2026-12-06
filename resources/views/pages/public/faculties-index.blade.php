@extends('layouts/landingLayout')

@section('title', 'Fakultas & Program Studi')

@section('content')
   <x-landing.page-hero
      title="Fakultas & Program Studi"
      subtitle="Daftar fakultas dan program studi aktif Universitas Cokroaminoto Makassar:UCM."
      :items="[['label' => 'Beranda', 'url' => route('landing.home')], ['label' => 'Fakultas']]" />

   <section class="pl-section">
      <div class="container">
         @if ($faculties->isNotEmpty())
            <div class="row g-4">
               @foreach ($faculties as $faculty)
                  <div class="col-md-6 col-xl-4">
                     <x-landing.faculty-card :faculty="$faculty" />
                  </div>
               @endforeach
            </div>
         @else
            <x-landing.empty-state
               title="Fakultas belum tersedia"
               message="Fakultas yang dipublikasikan akan tampil di halaman ini."
               icon="ri-school-line" />
         @endif
      </div>
   </section>
@endsection
