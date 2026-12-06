@extends('layouts/landingLayout')

@section('title', 'Program Studi')

@section('content')
   <x-landing.page-hero
      title="Program Studi"
      subtitle="Program studi aktif berdasarkan fakultas."
      :items="[['label' => 'Beranda', 'url' => route('landing.home')], ['label' => 'Program Studi']]" />

   <section class="pl-section">
      <div class="container">
         @forelse ($faculties as $faculty)
            @if (!empty($programsByFaculty[$faculty->id]))
               <h2 class="pl-section-title mb-3">{{ $faculty->name }}</h2>
               <div class="row g-4 mb-5">
                  @foreach ($programsByFaculty[$faculty->id] as $program)
                     <div class="col-md-6 col-xl-4">
                        <x-landing.program-card :program="$program" />
                     </div>
                  @endforeach
               </div>
            @endif
         @empty
            <x-landing.empty-state
               title="Belum ada program studi"
               message="Program studi yang dipublikasikan akan tampil di halaman ini."
               icon="ri-school-line" />
         @endforelse
      </div>
   </section>
@endsection
