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
            @php
               $levels = $faculty->studyPrograms->pluck('academicLevel.name')->filter()->unique()->values();
            @endphp
            @if ($levels->count() > 1)
               <div class="d-flex flex-wrap gap-2 mb-4" role="group" aria-label="Filter jenjang program studi" data-reveal>
                  <button type="button" class="btn-pl btn-pl-outline btn-pl-sm pl-filter-btn" data-filter-btn data-group="faculty-programs" data-level="all" aria-pressed="true">Semua Jenjang</button>
                  @foreach ($levels as $level)
                     <button type="button" class="btn-pl btn-pl-outline btn-pl-sm pl-filter-btn" data-filter-btn data-group="faculty-programs" data-level="{{ $level }}" aria-pressed="false">{{ $level }}</button>
                  @endforeach
               </div>
            @endif
            <div class="row g-4">
               @foreach ($faculty->studyPrograms as $program)
                  <div class="col-md-6 col-xl-4" data-filter-item="faculty-programs" data-level="{{ $program->academicLevel?->name }}">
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
