@extends('layouts/landingLayout')

@section('title', get_setting('landing.site_name', 'Universitas Cokroaminoto Makassar'))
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
      $advantagesPage = $data['advantages'] ?? null;
      $advItems = [];
      if ($advantagesPage) {
          preg_match_all('/<strong>(.*?)<\/strong>\s*[—-]\s*(.*?)<\/p>/s', $advantagesPage->content, $advMatches, PREG_SET_ORDER);
          foreach ($advMatches as $match) {
              $advItems[] = ['title' => trim(strip_tags($match[1])), 'text' => trim(strip_tags($match[2]))];
          }
          if ($advItems === []) {
              foreach (collect(preg_split('/<\/p>/i', $advantagesPage->content))->map(fn ($p) => trim(strip_tags($p)))->filter() as $paragraph) {
                  $advItems[] = ['title' => '', 'text' => $paragraph];
              }
          }
      }
      $campusLife = $data['campusLife'] ?? null;
      $faqPage = $data['faq'] ?? null;
      $faqItems = [];
      if ($faqPage) {
          preg_match_all('/<h3[^>]*>(.*?)<\/h3>\s*<p>(.*?)<\/p>/s', $faqPage->content, $faqMatches, PREG_SET_ORDER);
          foreach ($faqMatches as $match) {
              $faqItems[] = ['question' => trim(strip_tags($match[1])), 'answer' => $match[2]];
          }
      }
   @endphp

   <x-ui.hero :slides="$slides" :accreditation="$data['accreditation'] ?? null" />
   <div class="pl-motif" aria-hidden="true"></div>

   <section class="pl-section" id="jelajah" aria-labelledby="jelajah-title">
      <div class="container">
         <x-ui.section-heading
            eyebrow="Jelajah UCM"
            title="Temukan Layanan dan Informasi Penting"
            description="Universitas Cokroaminoto Makassar" />
         @php
            $jelajahItems = [];
            if ($data['profile']) {
                $jelajahItems[] = ['icon' => 'ri-building-line', 'title' => 'Profil Universitas', 'text' => 'Kenali identitas, visi, dan arah pengembangan kampus.', 'url' => route('landing.profile')];
            }
            $jelajahItems = array_merge($jelajahItems, [
                ['icon' => 'ri-school-line', 'title' => 'Fakultas', 'text' => 'Daftar fakultas di lingkungan Universitas Cokroaminoto Makassar.', 'url' => route('landing.faculties.index')],
                ['icon' => 'ri-graduation-cap-line', 'title' => 'Program Studi', 'text' => 'Jelajahi program studi berdasarkan jenjang dan fakultas.', 'url' => route('landing.study-programs.index')],
                ['icon' => 'ri-node-tree', 'title' => 'Struktur Organisasi', 'text' => 'Struktur pimpinan dan hierarki organisasi kampus.', 'url' => route('landing.organization-chart')],
                ['icon' => 'ri-newspaper-line', 'title' => 'Berita & Publikasi', 'text' => 'Berita dan informasi terbaru dari lingkungan kampus.', 'url' => route('landing.news.index')],
                ['icon' => 'ri-gallery-line', 'title' => 'Galeri', 'text' => 'Dokumentasi kegiatan dan suasana kampus.', 'url' => route('landing.gallery.index')],
                ['icon' => 'ri-contacts-line', 'title' => 'Kontak', 'text' => 'Hubungi kampus dan temukan informasi kontak resmi.', 'url' => route('landing.contact')],
                ['icon' => 'ri-login-box-line', 'title' => 'Masuk SIAKA', 'text' => 'Akses layanan sistem informasi akademik bagi sivitas kampus.', 'url' => auth()->check() ? route('dashboard') : route('login')],
            ]);
         @endphp
         <div class="row g-4">
            @foreach ($jelajahItems as $item)
               <div class="col-md-6 col-xl-3">
                  <a href="{{ $item['url'] }}" class="pl-card text-decoration-none" data-reveal>
                     <div class="p-4">
                        <i class="{{ $item['icon'] }} fs-2 text-primary d-block mb-2" aria-hidden="true"></i>
                        <h3 class="pl-card-title mb-1">{{ $item['title'] }}</h3>
                        <p class="pl-card-text mb-0">{{ $item['text'] }}</p>
                     </div>
                  </a>
               </div>
            @endforeach
         </div>
      </div>
   </section>

   @if ($profile)
      <section class="pl-section" id="tentang" aria-labelledby="profil-title">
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
                        <x-ui.image path="assets/img/landing/profil-utama-perpustakaan.webp" alt="Ilustrasi suasana perpustakaan" />
                     </figure>
                     <p class="pl-caption">Ilustrasi suasana perpustakaan · Foto “Students reading library” (CC0) via Rawpixel</p>
                  </div>
               @endif
            </div>
         </div>
      </section>
   @endif

   @if ($sambutan || ($data['rector'] ?? null))
      @php
         $rector = $data['rector'] ?? null;
         $rectorPerson = $rector['person'] ?? null;
         $rectorInitials = $rectorPerson
             ? collect(preg_split('/\s+/', trim($rectorPerson->full_name)))->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('')
             : 'UCM';
      @endphp
      <section class="pl-section pt-0" aria-labelledby="rektor-menyapa-title">
         <div class="container">
            <div class="row g-5 align-items-center">
               @if ($rectorPerson)
                  <div class="col-lg-4 text-center" data-reveal>
                     @if ($rectorPerson->photo)
                        <img src="{{ asset('storage/'.$rectorPerson->photo) }}" alt="{{ $rectorPerson->display_name }}" class="pl-rektor-avatar mb-3">
                     @else
                        <span class="pl-org-avatar mb-3" style="width:120px;height:120px;font-size:2.4rem" aria-hidden="true">{{ $rectorInitials }}</span>
                     @endif
                     <h3 class="h5 mb-1">{{ $rectorPerson->display_name }}</h3>
                     <p class="pl-meta mb-0">Rektor Universitas Cokroaminoto Makassar</p>
                     @if ($data['orgPeriod'])
                        <p class="pl-meta mb-0">{{ $data['orgPeriod']->name }}</p>
                     @endif
                  </div>
               @endif
               <div class="{{ $rectorPerson ? 'col-lg-8' : 'col-lg-10' }}" data-reveal>
                  <span class="pl-eyebrow">Rektor Menyapa</span>
                  <h2 id="rektor-menyapa-title" class="pl-section-title">{{ $sambutan?->title ?? 'Sambutan Rektor' }}</h2>
                  @if ($sambutan)
                     <div class="text-muted">{!! \Illuminate\Support\Str::limit(strip_tags($sambutan->content), 560) !!}</div>
                     @if ($sambutan->subtitle)
                        <p class="fw-semibold mt-3 mb-0">{{ $sambutan->subtitle }}</p>
                     @endif
                  @else
                     <p class="text-muted">Sambutan lengkap Rektor akan segera dipublikasikan. Informasi kegiatan dan aktivitas Rektor Universitas Cokroaminoto Makassar akan ditampilkan pada bagian ini setelah terverifikasi.</p>
                  @endif
               </div>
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

   @if (!empty($advItems))
      <section class="pl-section" id="keunggulan" aria-labelledby="keunggulan-title">
         <div class="container">
            <x-ui.section-heading
               eyebrow="Keunggulan Kampus"
               :title="$advantagesPage->title"
               :description="$advantagesPage->subtitle" />
            <div class="row g-4">
               @foreach ($advItems as $index => $item)
                  <div class="col-md-6 col-xl-3">
                     <div class="pl-card h-100" data-reveal>
                        <div class="p-4">
                           <i class="{{ ['ri-graduation-cap-line', 'ri-book-open-line', 'ri-flask-line', 'ri-community-line', 'ri-heart-line', 'ri-shield-check-line'][$index % 6] }} fs-2 text-primary d-block mb-2" aria-hidden="true"></i>
                           @if ($item['title'])
                              <h3 class="h5">{{ $item['title'] }}</h3>
                           @endif
                           <p class="pl-card-text mb-0">{{ $item['text'] }}</p>
                        </div>
                     </div>
                  </div>
               @endforeach
            </div>
         </div>
      </section>
   @endif

   @if ($data['latestNews']->isNotEmpty())
      <section class="pl-section" aria-labelledby="berita-title">
         <div class="container">
            <x-ui.section-heading
               eyebrow="Informasi dan Publikasi"
               title="Berita Utama"
               :url="route('landing.news.index')"
               link-label="Semua Berita" />
            <div class="row g-4">
               <div class="{{ $data['latestNews']->count() > 1 ? 'col-lg-8' : 'col-12' }}">
                  <x-landing.news-card :article="$data['latestNews']->first()" featured />
               </div>
               @if ($data['latestNews']->count() > 1)
                  <div class="col-lg-4">
                     <div data-reveal>
                        <h3 class="h5 mb-3">Berita Terbaru</h3>
                        <div class="d-grid gap-3 mb-4">
                           @foreach ($data['latestNews']->skip(1)->take(2) as $article)
                              <article>
                                 <div class="pl-meta mb-1">
                                    @if ($article->category?->name){{ $article->category->name }} · @endif{{ $article->published_at?->format('d M Y') }}
                                 </div>
                                 <h4 class="h6 mb-1">
                                    <a href="{{ route('landing.news.show', $article->slug) }}" class="text-decoration-none">{{ $article->title }}</a>
                                 </h4>
                                 <p class="pl-card-text mb-0">{{ \Illuminate\Support\Str::limit($article->excerpt ?? strip_tags($article->content), 90) }}</p>
                              </article>
                           @endforeach
                        </div>

                        <h3 class="h5 mb-3">Agenda Kegiatan</h3>
                        <div class="d-grid gap-3">
                           @foreach ($data['latestNews']->skip(1)->take(3) as $article)
                              <div class="d-flex gap-3 align-items-start">
                                 <div class="pl-agenda-date" aria-hidden="true">
                                    <span class="day">{{ $article->published_at?->format('d') }}</span>
                                    <span class="mon">{{ $article->published_at?->format('M') }}</span>
                                 </div>
                                 <div>
                                    <a href="{{ route('landing.news.show', $article->slug) }}" class="fw-semibold text-decoration-none">{{ $article->title }}</a>
                                    <div class="pl-meta">{{ $article->category?->name ?? 'Kegiatan Kampus' }}</div>
                                 </div>
                              </div>
                           @endforeach
                        </div>
                     </div>
                  </div>
               @endif
            </div>
         </div>
      </section>
   @endif

   <x-landing.org-preview :period="$data['orgPeriod'] ?? null" :leaders="$data['orgLeaders'] ?? collect()" />

   @if ($campusLife)
      <section class="pl-section pl-section-alt" id="kehidupan" aria-labelledby="kehidupan-title">
         <div class="container">
            <div class="row g-5 align-items-center">
               <div class="col-lg-6" data-reveal>
                  <span class="pl-eyebrow">Kehidupan Kampus</span>
                  <h2 id="kehidupan-title" class="pl-section-title">{{ $campusLife->title }}</h2>
                  @if ($campusLife->subtitle)
                     <p class="pl-lead">{{ $campusLife->subtitle }}</p>
                  @endif
                  <p class="text-muted">{{ \Illuminate\Support\Str::limit(strip_tags($campusLife->content), 420) }}</p>
               </div>
               <div class="col-lg-6" data-reveal>
                  @if ($campusLife->image_path)
                     <figure class="pl-overview-media mb-0">
                        <x-ui.image :path="'storage/'.$campusLife->image_path" :alt="$campusLife->title" />
                     </figure>
                  @else
                     <figure class="pl-overview-media mb-0">
                        <x-ui.image path="assets/img/landing/kehidupan-buku-terbuka.webp" alt="Tumpukan buku terbuka dari berbagai bidang ilmu pengetahuan" />
                     </figure>
                     <p class="pl-caption">Ilustrasi literasi · Foto “Open Books” oleh Matt Bango (CC0) via StockSnap</p>
                  @endif
               </div>
            </div>
         </div>
      </section>
   @endif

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

   <section class="pl-section" id="pendaftaran" aria-labelledby="pendaftaran-title">
      <div class="container">
         <x-ui.section-heading
            eyebrow="Pendaftaran"
            title="Alur Pendaftaran"
            description="Langkah umum untuk memulai perkuliahan di Universitas Cokroaminoto Makassar. Jadwal dan persyaratan resmi diumumkan melalui kanal resmi kampus." />
         @php
            $steps = [
                ['Kenali Program Studi', 'Telusuri fakultas dan program studi yang sesuai dengan minat Anda.'],
                ['Hubungi Kampus', 'Sampaikan pertanyaan melalui halaman kontak atau kunjungi kampus.'],
                ['Konsultasi & Persiapan Berkas', 'Siapkan dokumen yang dipersyaratkan sesuai ketentuan penerimaan.'],
                ['Pendaftaran & Verifikasi', 'Lengkapi proses pendaftaran dan verifikasi berkas oleh kampus.'],
                ['Daftar Ulang', 'Selesaikan daftar ulang dan bersiap memulai perkuliahan.'],
            ];
         @endphp
         <ol class="pl-steps" data-reveal>
            @foreach ($steps as [$stepTitle, $stepText])
               <li class="pl-step">
                  <h3>{{ $stepTitle }}</h3>
                  <p>{{ $stepText }}</p>
               </li>
            @endforeach
         </ol>
         <div class="mt-4" data-reveal>
            <x-ui.button :href="route('landing.contact')">Mulai Konsultasi <i class="ri-arrow-right-line" aria-hidden="true"></i></x-ui.button>
         </div>
      </div>
   </section>

   @if (!empty($faqItems))
      <section class="pl-section pl-section-alt pt-0" id="faq" aria-labelledby="faq-title">
         <div class="container" style="max-width: 880px;">
            <x-ui.section-heading
               eyebrow="Bantuan"
               :title="$faqPage->title"
               :description="$faqPage->subtitle" />
            <div data-reveal>
               @foreach ($faqItems as $faqItem)
                  <details class="pl-faq-item">
                     <summary>{{ $faqItem['question'] }}</summary>
                     <div class="pl-faq-body">{!! $faqItem['answer'] !!}</div>
                  </details>
               @endforeach
            </div>
         </div>
      </section>
   @endif

   <section class="pl-section pt-0" aria-labelledby="cta-penutup-title">
      <div class="container">
         <div class="pl-cta" data-reveal>
            <span class="pl-eyebrow justify-content-center">Universitas Cokroaminoto Makassar</span>
            <h2 id="cta-penutup-title" class="pl-section-title">Siap Bergabung dengan UCM?</h2>
            <p class="mb-4">Kenali fakultas dan program studi kami, lalu hubungi kampus untuk informasi lebih lanjut mengenai perkuliahan dan pendaftaran.</p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
               <x-ui.button variant="accent" size="lg" :href="route('landing.contact')">Hubungi Kami</x-ui.button>
               <x-ui.button variant="ghost" size="lg" :href="route('landing.faculties.index')">Jelajahi Fakultas</x-ui.button>
            </div>
         </div>
      </div>
   </section>
@endsection
