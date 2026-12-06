@extends('layouts/landingLayout')

@section('title', 'Program Studi')

@section('content')
   <x-landing.page-hero
      title="Program Studi"
      subtitle="Program studi aktif berdasarkan fakultas."
      :items="[['label' => 'Beranda', 'url' => route('landing.home')], ['label' => 'Program Studi']]" />

   <section class="pl-section">
      <div class="container">
         @php
            $levels = collect($programsByFaculty)->flatten()->pluck('academicLevel.name')->filter()->unique()->values();
         @endphp
         @if ($levels->count() > 1)
            <div class="d-flex flex-wrap gap-2 mb-4" role="group" aria-label="Filter jenjang program studi" data-reveal>
               <button type="button" class="btn-pl btn-pl-outline btn-pl-sm pl-filter-btn" data-filter-btn data-group="programs" data-level="all" aria-pressed="true">Semua Jenjang</button>
               @foreach ($levels as $level)
                  <button type="button" class="btn-pl btn-pl-outline btn-pl-sm pl-filter-btn" data-filter-btn data-group="programs" data-level="{{ $level }}" aria-pressed="false">{{ $level }}</button>
               @endforeach
            </div>
         @endif
         @forelse ($faculties as $faculty)
            @if (!empty($programsByFaculty[$faculty->id]))
               <h2 class="pl-section-title mb-3">{{ $faculty->name }}</h2>
               <div class="row g-4 mb-5">
                  @foreach ($programsByFaculty[$faculty->id] as $program)
                     <div class="col-md-6 col-xl-4" data-filter-item="programs" data-level="{{ $program->academicLevel?->name }}">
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
