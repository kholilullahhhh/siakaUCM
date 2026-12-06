@extends('layouts/landingLayout')

@section('title', 'Kontak')

@section('content')
   @php
      $unverified = fn ($value) => ! $value || str_contains(strtolower((string) $value), 'belum terverifikasi');
      $address = get_setting('landing.contact_address', '');
      $phone = get_setting('landing.contact_phone', '');
      $email = get_setting('landing.contact_email', '');
      $website = get_setting('landing.contact_website', '');
      $mapsUrl = get_setting('landing.maps_url', '');
      $hasAnyContact = ! $unverified($address) || ! $unverified($phone) || ! $unverified($email) || ! $unverified($website);
   @endphp

   <x-landing.page-hero
      title="Kontak Universitas"
      subtitle="Hubungi universitas melalui informasi resmi berikut."
      :items="[['label' => 'Beranda', 'url' => route('landing.home')], ['label' => 'Kontak']]" />

   <section class="pl-section">
      <div class="container">
         @if ($hasAnyContact)
            <div class="row g-4">
               @unless ($unverified($address))
                  <div class="col-md-6 col-xl-3">
                     <div class="pl-card" data-reveal>
                        <div class="pl-card-body">
                           <i class="ri-map-pin-line fs-3 text-primary" aria-hidden="true"></i>
                           <h2 class="pl-card-title">Alamat</h2>
                           <p class="pl-card-text">{{ $address }}</p>
                           @if ($mapsUrl)
                              <a href="{{ $mapsUrl }}" class="btn-pl btn-pl-outline btn-pl-sm text-decoration-none mt-auto align-self-start" target="_blank" rel="noopener">
                                 <i class="ri-map-line" aria-hidden="true"></i> Lihat Peta
                              </a>
                           @endif
                        </div>
                     </div>
                  </div>
               @endunless
               @unless ($unverified($phone))
                  <div class="col-md-6 col-xl-3">
                     <div class="pl-card" data-reveal>
                        <div class="pl-card-body">
                           <i class="ri-phone-line fs-3 text-primary" aria-hidden="true"></i>
                           <h2 class="pl-card-title">Telepon</h2>
                           <p class="pl-card-text"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a></p>
                        </div>
                     </div>
                  </div>
               @endunless
               @unless ($unverified($email))
                  <div class="col-md-6 col-xl-3">
                     <div class="pl-card" data-reveal>
                        <div class="pl-card-body">
                           <i class="ri-mail-line fs-3 text-primary" aria-hidden="true"></i>
                           <h2 class="pl-card-title">Email</h2>
                           <p class="pl-card-text"><a href="mailto:{{ $email }}">{{ $email }}</a></p>
                        </div>
                     </div>
                  </div>
               @endunless
               @unless ($unverified($website))
                  <div class="col-md-6 col-xl-3">
                     <div class="pl-card" data-reveal>
                        <div class="pl-card-body">
                           <i class="ri-global-line fs-3 text-primary" aria-hidden="true"></i>
                           <h2 class="pl-card-title">Website</h2>
                           <p class="pl-card-text"><a href="{{ $website }}" target="_blank" rel="noopener">{{ $website }}</a></p>
                        </div>
                     </div>
                  </div>
               @endunless
            </div>
         @else
            <x-landing.empty-state
               title="Informasi kontak belum tersedia"
               message="Kontak resmi universitas akan ditampilkan di halaman ini setelah terverifikasi."
               icon="ri-contacts-line" />
         @endif

         @if ($unverified($phone) || $unverified($email))
            <x-ui.alert variant="verification" class="mt-4">
               <strong>Informasi kontak sedang dikonfirmasi.</strong>
               Nomor telepon dan/atau surel resmi akan ditampilkan di halaman ini begitu tersedia.
            </x-ui.alert>
         @endif

         <div class="pl-map-embed mt-4" data-reveal>
            <iframe title="Peta lokasi Universitas Cokroaminoto Makassar" src="https://www.openstreetmap.org/export/embed.html?bbox=119.4898%2C-5.1406%2C119.5218%2C-5.1086&layer=mapnik&marker=-5.1246298%2C119.5058043" loading="lazy"></iframe>
            <p class="pl-caption">Peta wilayah Jl. Perintis Kemerdekaan, Tamalanrea, Makassar — titik perkiraan dari alamat yang sedang dikonfirmasi; titik pasti kampus menunggu konfirmasi.</p>
         </div>

         <form id="contactForm" class="pl-filter-bar mt-4" data-contact-email="{{ $unverified($email) ? '' : $email }}" data-reveal>
            <h2 class="h5 mb-3">Formulir Pertanyaan</h2>
            <div class="row g-3">
               <div class="col-md-6">
                  <label class="form-label" for="cfName">Nama</label>
                  <input class="form-control" id="cfName" name="name" type="text" autocomplete="name" required>
               </div>
               <div class="col-md-6">
                  <label class="form-label" for="cfEmail">Surel</label>
                  <input class="form-control" id="cfEmail" name="email" type="email" autocomplete="email" required>
               </div>
               <div class="col-12">
                  <label class="form-label" for="cfSubject">Subjek</label>
                  <input class="form-control" id="cfSubject" name="subject" type="text">
               </div>
               <div class="col-12">
                  <label class="form-label" for="cfMessage">Pesan</label>
                  <textarea class="form-control" id="cfMessage" name="message" rows="4" required></textarea>
               </div>
            </div>
            <x-ui.button type="submit" id="contactSubmit" class="mt-3">Kirim via Surel <i class="ri-send-plane-line" aria-hidden="true"></i></x-ui.button>
            <p id="contactStatus" class="small mt-2 mb-0" role="status" aria-live="polite"></p>
         </form>

         @php
            $socials = array_filter([
                'facebook' => get_setting('landing.social_facebook', ''),
                'instagram' => get_setting('landing.social_instagram', ''),
                'youtube' => get_setting('landing.social_youtube', ''),
                'x' => get_setting('landing.social_x', ''),
                'linkedin' => get_setting('landing.social_linkedin', ''),
            ]);
         @endphp
         @if ($socials)
            <div class="mt-5" data-reveal>
               <h2 class="pl-section-title">Media Sosial</h2>
               <div class="d-flex flex-wrap gap-2">
                  @foreach ($socials as $social => $socialUrl)
                     <a href="{{ $socialUrl }}" class="btn-pl btn-pl-outline btn-pl-sm text-decoration-none" target="_blank" rel="noopener">
                        <i class="ri-{{ $social === 'x' ? 'twitter-x' : $social }}-line" aria-hidden="true"></i> {{ ucfirst($social) }}
                     </a>
                  @endforeach
               </div>
            </div>
         @endif
      </div>
   </section>
@endsection
