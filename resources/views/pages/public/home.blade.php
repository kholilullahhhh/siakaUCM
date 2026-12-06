@extends('layouts/landingLayout')

@section('title', get_setting('landing.site_name', 'Universitas Cokroaminoto Makassar:UCM'))
@section('meta-description', get_setting('landing.seo_description', get_setting('landing.description', '')))

@section('content')
   @php
      $slides = $data['slides'];
      $profile = $data['profile'] ?? null;
      $profileText = $profile ? \Illuminate\Support\Str::limit(strip_tags($profile->content), 420) : '';
      $visionMission = $data['visionMission'] ?? null;
      $vmParagraphs = $visionMission
          ? collect(preg_split('/<\/p>/i', $visionMission->content))->map(fn ($p) => trim(strip_tags($p)))->filter()->values()
          : collect();
      $visionText = $vmParagraphs->first();
      $missionItems = $vmParagraphs->count() > 1 ? $vmParagraphs->slice(1)->values() : collect();
      $sambutan = $data['sambutan'] ?? null;
      $research = $data['research'] ?? null;
   @endphp

   <x-landing.hero-slider :slides="$slides" />

   @if ($data['stats']->isNotEmpty())
      <section class="pl-stats" aria-label="Statistik universitas">
         <div class="container">
            <div class="row g-3">
               @foreach ($data['stats'] as $stat)
                  @php
                     $count = null;
                     $resolved = trim((string) $stat->resolved_value);
                     if (preg_match('/^\d{1,3}(\.\d{3})+$/', $resolved) || preg_match('/^\d+$/', $resolved)) {
                         $count = (int) preg_replace('/[^0-9]/', '', $resolved);
                     }
                  @endphp
                  <div class="col-md-3 col-6">
                     <x-landing.stat-item :value="$stat->resolved_value" :label="$stat->label" :suffix="$stat->suffix ?? ''" :count="$count" />
                  </div>
               @endforeach
            </div>
         </div>
      </section>
   @endif

   @if ($profile)
      <section class="pl-section" aria-labelledby="profil-title">
         <div class="container">
            <div class="row g-5 align-items-center">
               <div class="col-lg-6" data-reveal>
                  <span class="pl-eyebrow">Profil Universitas</span>
                  <h2 id="profil-title" class="pl-section-title">{{ $profile->title }}</h2>
                  @if ($profile->subtitle)
                     <p class="pl-lead">{{ $profile->subtitle }}</p>
                  @endif
                  <p class="text-muted">{{ $profileText }}</p>
                  <a href="{{ route('landing.profile') }}" class="btn-pl btn-pl-outline btn-pl-sm text-decoration-none mt-2">
                     Baca Profil Lengkap <i class="ri-arrow-right-line" aria-hidden="true"></i>
                  </a>
               </div>
               @if ($profile->image_path)
                  <div class="col-lg-6" data-reveal>
                     <figure class="pl-overview-media mb-0">
                        <img src="{{ asset('storage/'.$profile->image_path) }}" alt="{{ $profile->title }}" loading="lazy">
                     </figure>
                     @if ($profile->subtitle)
                        <p class="pl-caption">{{ $profile->subtitle }}</p>
                     @endif
                  </div>
               @elseif (file_exists(public_path('assets/img/landing/profil-utama-perpustakaan.webp')))
                  <div class="col-lg-6" data-reveal>
                     <figure class="pl-overview-media mb-0">
                        <img src="{{ asset('assets/img/landing/profil-utama-perpustakaan.webp') }}" alt="Ilustrasi suasana perpustakaan" loading="lazy">
                     </figure>
                     <p class="pl-caption">Ilustrasi suasana perpustakaan · Foto “Students reading library” (CC0) via Rawpixel</p>
                  </div>
               @endif
            </div>
         </div>
      </section>
   @endif

   @if ($sambutan)
      <section class="pl-section pt-0" aria-labelledby="sambutan-title">
         <div class="container">
            <div class="row g-5 align-items-center">
               <div class="{{ $sambutan->image_path ? 'col-lg-8' : 'col-lg-10' }}" data-reveal>
                  <span class="pl-eyebrow">Sambutan Pimpinan</span>
                  <h2 id="sambutan-title" class="pl-section-title">{{ $sambutan->title }}</h2>
                  <div class="text-muted">{!! \Illuminate\Support\Str::limit(strip_tags($sambutan->content), 560) !!}</div>
                  @if ($sambutan->subtitle)
                     <p class="fw-semibold mt-3 mb-0">{{ $sambutan->subtitle }}</p>
                  @endif
               </div>
               @if ($sambutan->image_path)
                  <div class="col-lg-4" data-reveal>
                     <figure class="pl-overview-media mb-0">
                        <img src="{{ asset('storage/'.$sambutan->image_path) }}" alt="{{ $sambutan->title }}" loading="lazy">
                     </figure>
                  </div>
               @endif
            </div>
         </div>
      </section>
   @endif

   @if ($visionMission && $visionText)
      <section class="pl-section pt-0" aria-labelledby="visi-misi-title">
         <div class="container">
            <div class="pl-vision" data-reveal>
               <div class="row g-4">
                  <div class="col-lg-5">
                     <span class="pl-eyebrow">Visi &amp; Misi</span>
                     <h2 id="visi-misi-title" class="pl-section-title text-white">{{ $visionMission->title }}</h2>
                     <blockquote class="pl-vision-quote mb-0">“{{ $visionText }}”</blockquote>
                     <a href="{{ route('landing.vision-mission') }}" class="btn-pl btn-pl-ghost btn-pl-sm text-decoration-none mt-3">
                        Visi &amp; Misi Lengkap <i class="ri-arrow-right-line" aria-hidden="true"></i>
                     </a>
                  </div>
                  <div class="col-lg-7">
                     @if ($missionItems->isNotEmpty())
                        <h3 class="h5 text-white mb-3">Misi</h3>
                        <ol class="pl-mission">
                           @foreach ($missionItems as $mission)
                              <li><span>{{ $mission }}</span></li>
                           @endforeach
                        </ol>
                     @endif
                  </div>
               </div>
            </div>
         </div>
      </section>
   @endif

   @if ($research)
      <section class="pl-section pl-section-alt" aria-labelledby="penelitian-title">
         <div class="container">
            <x-landing.section-heading
               eyebrow="Tri Dharma Perguruan Tinggi"
               :title="$research->title"
               :url="route('landing.research')"
               link-label="Selengkapnya" />
            <div class="row">
               <div class="col-lg-8" data-reveal>
                  @if ($research->subtitle)
                     <p class="pl-lead">{{ $research->subtitle }}</p>
                  @endif
                  <p class="text-muted">{{ \Illuminate\Support\Str::limit(strip_tags($research->content), 420) }}</p>
                  <a href="{{ route('landing.research') }}" class="btn-pl btn-pl-outline btn-pl-sm text-decoration-none mt-2">
                     Penelitian &amp; Pengabdian <i class="ri-arrow-right-line" aria-hidden="true"></i>
                  </a>
               </div>
            </div>
         </div>
      </section>
   @endif

   @if ($data['faculties']->isNotEmpty())
      <section class="pl-section pl-section-alt" aria-labelledby="fakultas-title">
         <div class="container">
            <x-landing.section-heading
               eyebrow="Akademik"
               title="Fakultas & Program Studi"
               :url="route('landing.faculties.index')"
               link-label="Lihat Semua" />
            <div class="row g-4">
               @foreach ($data['faculties']->take(4) as $faculty)
                  <div class="col-md-6 col-xl-3">
                     <x-landing.faculty-card :faculty="$faculty" />
                  </div>
               @endforeach
            </div>
         </div>
      </section>
   @endif

   @if ($data['latestNews']->isNotEmpty())
      <section class="pl-section" aria-labelledby="berita-title">
         <div class="container">
            <x-landing.section-heading
               eyebrow="Kabar Kampus"
               title="Berita Terbaru"
               :url="route('landing.news.index')"
               link-label="Semua Berita" />
            <x-landing.news-card :article="$data['latestNews']->first()" featured />
            @if ($data['latestNews']->count() > 1)
               <div class="row g-4 mt-2">
                  @foreach ($data['latestNews']->skip(1) as $article)
                     <div class="col-md-6">
                        <x-landing.news-card :article="$article" />
                     </div>
                  @endforeach
               </div>
            @endif
         </div>
      </section>
   @endif

   <x-landing.org-preview :period="$data['orgPeriod'] ?? null" :leaders="$data['orgLeaders'] ?? collect()" />

   @if (($data['gallery'] ?? collect())->isNotEmpty())
      <section class="pl-section" aria-labelledby="galeri-title">
         <div class="container">
            <x-landing.section-heading
               eyebrow="Galeri"
               title="Suasana Kampus"
               :url="route('landing.gallery.index')"
               link-label="Galeri Lengkap" />
            <x-landing.gallery-grid :items="$data['gallery']" />
         </div>
      </section>
   @endif

   @if (($data['facilities'] ?? collect())->isNotEmpty())
      <section class="pl-section pl-section-alt pt-0" aria-labelledby="fasilitas-title">
         <div class="container">
            <x-landing.section-heading
               eyebrow="Fasilitas"
               title="Fasilitas Kampus"
               :url="route('landing.facilities.index')"
               link-label="Semua Fasilitas" />
            @foreach ($data['facilities'] as $index => $facility)
               <x-landing.facility-row :facility="$facility" :reversed="$index % 2 === 1" />
            @endforeach
         </div>
      </section>
   @endif
@endsection
