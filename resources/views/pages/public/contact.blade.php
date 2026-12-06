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
