@extends('layouts/landingLayout')

@section('title', $program->name)
@section('meta-description', \Illuminate\Support\Str::limit(strip_tags($program->description ?? ''), 160))

@section('content')
   @php
      $subtitleParts = array_filter([
          $program->faculty?->name,
          $program->head_name && ! str_contains(strtolower($program->head_name), 'belum terverifikasi')
              ? 'Ketua Program Studi: '.$program->head_name
              : null,
          $program->accreditation ? 'Akreditasi: '.$program->accreditation : null,
      ]);
   @endphp
   <x-landing.page-hero
      :title="$program->name"
      :subtitle="$subtitleParts ? implode(' · ', $subtitleParts) : null"
      :items="[['label' => 'Beranda', 'url' => route('landing.home')], ['label' => 'Program Studi', 'url' => route('landing.study-programs.index')], ['label' => $program->name]]" />

   <section class="pl-section">
      <div class="container" style="max-width:920px;">
         @if ($program->image_path)
            <figure class="pl-figure">
               <img src="{{ asset('storage/'.$program->image_path) }}" alt="{{ $program->name }}">
            </figure>
         @endif
         @if ($program->description)
            <div class="pl-content">{!! nl2br(e($program->description)) !!}</div>
         @endif

         <div class="pl-card mt-5" data-reveal>
            <div class="card-body row g-3 text-center p-4">
               <div class="col-md-4">
                  <span class="pl-meta d-block">Jenjang</span>
                  <strong>{{ $program->academicLevel?->name ?? '-' }}</strong>
               </div>
               <div class="col-md-4">
                  <span class="pl-meta d-block">Fakultas</span>
                  <strong>{{ $program->faculty?->name ?? '-' }}</strong>
               </div>
               <div class="col-md-4">
                  <span class="pl-meta d-block">Total SKS</span>
                  <strong>{{ $program->total_sks_required ?: '-' }}</strong>
               </div>
            </div>
         </div>

         <div class="mt-4">
            <a href="{{ route('landing.study-programs.index') }}" class="btn-pl btn-pl-outline btn-pl-sm text-decoration-none">
               <i class="ri-arrow-left-line" aria-hidden="true"></i> Semua Program Studi
            </a>
         </div>
      </div>
   </section>
@endsection
