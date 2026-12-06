@extends('layouts/landingLayout')

@section('title', $faculty->name)
@section('meta-description', \Illuminate\Support\Str::limit(strip_tags($faculty->description ?? ''), 160))

@section('content')
   @php
      $subtitle = $faculty->dean_name && ! str_contains(strtolower($faculty->dean_name), 'belum terverifikasi')
          ? 'Dekan: '.$faculty->dean_name
          : null;
   @endphp
   <x-landing.page-hero
      :title="$faculty->name"
      :subtitle="$subtitle"
      :items="[['label' => 'Beranda', 'url' => route('landing.home')], ['label' => 'Fakultas', 'url' => route('landing.faculties.index')], ['label' => $faculty->name]]" />

   <section class="pl-section">
      <div class="container" style="max-width:1080px;">
         @if ($faculty->image_path)
            <figure class="pl-figure">
               <img src="{{ asset('storage/'.$faculty->image_path) }}" alt="{{ $faculty->name }}">
            </figure>
         @endif
         @if ($faculty->description)
            <div class="pl-content mb-5">{!! nl2br(e($faculty->description)) !!}</div>
         @endif

         <x-landing.section-heading eyebrow="Akademik" title="Program Studi" />
         @if ($faculty->studyPrograms->isNotEmpty())
            <div class="row g-4">
               @foreach ($faculty->studyPrograms as $program)
                  <div class="col-md-6 col-xl-4">
                     <x-landing.program-card :program="$program" />
                  </div>
               @endforeach
            </div>
         @else
            <x-landing.empty-state
               title="Belum ada program studi"
               message="Program studi yang dipublikasikan pada fakultas ini akan tampil di halaman ini."
               icon="ri-school-line" />
         @endif
      </div>
   </section>
@endsection
