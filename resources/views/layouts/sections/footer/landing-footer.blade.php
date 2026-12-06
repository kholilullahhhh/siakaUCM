@php
   $siteName = get_setting('landing.site_name', 'Universitas Cokroaminoto Makassar');
   $footerText = get_setting('landing.footer_text', '');
   $copyrightText = get_setting('landing.copyright_text', '© '.date('Y').' '.$siteName.'. Seluruh hak cipta dilindungi.');
   $unverified = fn ($value) => ! $value || str_contains(strtolower((string) $value), 'belum terverifikasi');
   $address = get_setting('landing.contact_address', '');
   $phone = get_setting('landing.contact_phone', '');
   $email = get_setting('landing.contact_email', '');
   $website = get_setting('landing.contact_website', '');
   $pageRepository = app(\App\Repositories\LandingPageRepository::class);
   $profilPublished = $pageRepository->publishedByKey('profil') !== null;
   $visionPublished = $pageRepository->publishedByKey('visi-misi') !== null;
@endphp
<footer class="pl-footer">
   <div class="pl-motif" aria-hidden="true"></div>
   <div class="container">
      <div class="row g-4">
         <div class="col-lg-3 col-md-6">
            <div class="d-flex align-items-center gap-2 mb-3">
               <span class="pl-brand-mark" aria-hidden="true">UCM</span>
               <span class="fw-semibold">{{ $siteName }}</span>
            </div>
            @if ($footerText)
               <p class="mb-3">{{ $footerText }}</p>
            @endif
            <div class="d-flex gap-2">
               @foreach (['facebook' => 'ri-facebook-fill', 'instagram' => 'ri-instagram-line', 'youtube' => 'ri-youtube-fill', 'x' => 'ri-twitter-x-line', 'linkedin' => 'ri-linkedin-fill'] as $social => $icon)
                  @if (get_setting('landing.social_'.$social))
                     <a class="pl-social" href="{{ get_setting('landing.social_'.$social) }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($social) }} {{ $siteName }}"><i class="{{ $icon }}" aria-hidden="true"></i></a>
                  @endif
               @endforeach
            </div>
         </div>
         <div class="col-lg-2 col-md-6">
            <h3>Navigasi</h3>
            <ul class="pl-footer-list">
               @if ($profilPublished)
                  <li><a href="{{ route('landing.profile') }}">Profil Universitas</a></li>
               @endif
               @if ($visionPublished)
                  <li><a href="{{ route('landing.vision-mission') }}">Visi &amp; Misi</a></li>
               @endif
               <li><a href="{{ route('landing.faculties.index') }}">Fakultas</a></li>
               <li><a href="{{ route('landing.study-programs.index') }}">Program Studi</a></li>
               <li><a href="{{ route('landing.organization-chart') }}">Struktur Organisasi</a></li>
               <li><a href="{{ route('landing.news.index') }}">Berita</a></li>
               <li><a href="{{ route('landing.gallery.index') }}">Galeri</a></li>
            </ul>
         </div>
         <div class="col-lg-2 col-md-6">
            <h3>SIAKA</h3>
            <p class="mb-3">Akses layanan akademik untuk dosen dan mahasiswa melalui portal Sistem Informasi Akademik.</p>
            <x-ui.button variant="accent" size="sm" :href="auth()->check() ? route('dashboard') : route('login')">
               <i class="ri-login-box-line" aria-hidden="true"></i> Masuk SIAKA
            </x-ui.button>
         </div>
         <div class="col-lg-2 col-md-6">
            <h3>Kontak</h3>
            <ul class="pl-footer-list">
               @unless ($unverified($address))
                  <li><span><i class="ri-map-pin-line me-2" aria-hidden="true"></i>{{ $address }}</span></li>
               @endunless
               @unless ($unverified($phone))
                  <li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}"><i class="ri-phone-line me-2" aria-hidden="true"></i>{{ $phone }}</a></li>
               @endunless
               @unless ($unverified($email))
                  <li><a href="mailto:{{ $email }}"><i class="ri-mail-line me-2" aria-hidden="true"></i>{{ $email }}</a></li>
               @endunless
               @unless ($unverified($website))
                  <li><a href="{{ $website }}" target="_blank" rel="noopener"><i class="ri-global-line me-2" aria-hidden="true"></i>{{ $website }}</a></li>
               @endunless
               @if ($unverified($address) && $unverified($phone) && $unverified($email) && $unverified($website))
                  <li><a href="{{ route('landing.contact') }}">Hubungi kami</a></li>
               @endif
            </ul>
         </div>
         <div class="col-lg-3 col-md-6">
            <h3>Lokasi</h3>
            <div class="pl-footer-map">
               <iframe title="Peta lokasi Universitas Cokroaminoto Makassar" src="https://www.openstreetmap.org/export/embed.html?bbox=119.4958%2C-5.1346%2C119.5158%2C-5.1146&layer=mapnik&marker=-5.1246298%2C119.5058043" loading="lazy"></iframe>
               <p class="small opacity-75 mt-1 mb-0">Perkiraan lokasi Jl. Perintis Kemerdekaan, Tamalanrea, Makassar — titik pasti kampus menunggu konfirmasi.</p>
            </div>
         </div>
      </div>
      <div class="pl-footer-bottom d-flex flex-wrap justify-content-between gap-2">
         <span>{{ $copyrightText }}</span>
         <a href="{{ route('landing.sitemap') }}">Sitemap</a>
      </div>
   </div>
</footer>
