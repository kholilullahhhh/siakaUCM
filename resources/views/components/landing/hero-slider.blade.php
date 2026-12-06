@props(['slides', 'accreditation' => null])
@php
   $siteName = get_setting('landing.site_name', 'Universitas Cokroaminoto Makassar:UCM');
   $tagline = get_setting('landing.tagline', '');
   $dashboardUrl = auth()->check() ? route('dashboard') : route('login');
   $dashboardLabel = auth()->check() ? 'Dashboard' : 'Masuk SIAKA';
   // Licensed stock illustrations used only when the CMS slide has no photo.
   // They depict generic campus atmosphere, never UCM facilities. See docs/SIAKA_LANDING_ASSETS.md.
   $heroFallbacks = [
      ['path' => 'assets/img/landing/hero-01-jembatan-kampus.webp', 'credit' => 'Ilustrasi suasana kampus · Foto oleh Fons Heijnsbroek (CC0) via Wikimedia Commons'],
      ['path' => 'assets/img/landing/hero-02-ruang-kuliah.webp', 'credit' => 'Ilustrasi ruang kuliah · Foto oleh Garden Sprite (CC0) via Wikimedia Commons'],
      ['path' => 'assets/img/landing/profil-utama-perpustakaan.webp', 'credit' => 'Ilustrasi suasana perpustakaan · Foto “Students reading library” (CC0) via Rawpixel'],
      ['path' => 'assets/img/landing/kehidupan-buku-terbuka.webp', 'credit' => 'Ilustrasi literasi · Foto “Open Books” oleh Matt Bango (CC0) via StockSnap'],
   ];
@endphp

<section class="pl-hero" aria-label="Unggulan universitas">
   @if ($slides->isNotEmpty())
      <div id="landingHero" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="6000">
         @if ($slides->count() > 1)
            <div class="carousel-indicators pl-hero-indicators">
               @foreach ($slides as $index => $slide)
                  <button type="button" data-bs-target="#landingHero" data-bs-slide-to="{{ $index }}" class="{{ $index === 0 ? 'active' : '' }}" aria-label="Slide {{ $index + 1 }}: {{ $slide->title }}" @if ($index === 0) aria-current="true" @endif></button>
               @endforeach
            </div>
         @endif

         <div class="carousel-inner">
            @foreach ($slides as $index => $slide)
               <div class="carousel-item {{ $index === 0 ? 'active' : '' }}">
                  @php
                     $fallback = $heroFallbacks[$index % count($heroFallbacks)];
                     $useFallback = ! $slide->image_path && file_exists(public_path($fallback['path']));
                     // Never point a CTA at an unpublished landing page (404):
                     // fall back to the faculties index, which always resolves.
                     $buttonUrl = $slide->button_url;
                     $pageRouteKeys = [
                         '/profil' => 'profil',
                         '/profil/visi-misi' => 'visi-misi',
                         '/tentang-kami' => 'tentang',
                         '/penelitian-dan-pengabdian' => 'penelitian-pengabdian',
                     ];
                     $trimmedButtonUrl = $buttonUrl ? rtrim($buttonUrl, '/') : '';
                     $fallbackBase = preg_replace('/\.webp$/', '', $fallback['path']);
                     $fallbackSrcsetParts = [];
                     foreach ([480, 800, 1200] as $variantWidth) {
                         if (file_exists(public_path($fallbackBase.'-'.$variantWidth.'.webp'))) {
                             $fallbackSrcsetParts[] = asset($fallbackBase.'-'.$variantWidth.'.webp').' '.$variantWidth.'w';
                         }
                     }
                     $fallbackSrcset = '';
                     if ($fallbackSrcsetParts) {
                         $mainWidth = @getimagesize(public_path($fallback['path']))[0] ?? 1920;
                         $fallbackSrcset = implode(', ', $fallbackSrcsetParts).', '.asset($fallback['path']).' '.$mainWidth.'w';
                     }
                     if (isset($pageRouteKeys[$trimmedButtonUrl])
                         && app(\App\Repositories\LandingPageRepository::class)->publishedByKey($pageRouteKeys[$trimmedButtonUrl]) === null) {
                         $buttonUrl = route('landing.faculties.index');
                     }
                  @endphp
                  @if ($slide->image_path)
                     <div class="pl-hero-media">
                        <img src="{{ asset('storage/'.$slide->image_path) }}" alt="{{ $slide->title }}" @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif>
                     </div>
                  @elseif ($useFallback)
                     <div class="pl-hero-media" aria-hidden="true">
                        <img src="{{ asset($fallback['path']) }}" alt="" @if ($fallbackSrcset) srcset="{{ $fallbackSrcset }}" sizes="(max-width: 768px) 100vw, 1200px" @endif @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif>
                     </div>
                  @endif
                  <div class="container">
                     <div class="pl-hero-content">
                        <span class="pl-eyebrow">{{ $siteName }}</span>
                        @if ($index === 0 && $accreditation)
                           <x-ui.badge variant="success" class="align-self-start mb-3"><i class="ri-shield-check-line" aria-hidden="true"></i> Akreditasi Institusi: {{ $accreditation->resolved_value }}{{ $accreditation->suffix }}</x-ui.badge>
                        @endif
                        @if ($index === 0)
                           <h1 class="pl-hero-title">{{ $slide->title }}</h1>
                        @else
                           <p class="pl-hero-title" aria-hidden="true">{{ $slide->title }}</p>
                        @endif
                        @if ($slide->subtitle)
                           <p class="pl-hero-subtitle">{{ $slide->subtitle }}</p>
                        @endif
                        @if ($slide->description)
                           <p class="pl-hero-desc">{{ $slide->description }}</p>
                        @endif
                        <div class="pl-hero-actions">
                           @if ($slide->button_label && $buttonUrl)
                              <a href="{{ $buttonUrl }}" class="btn-pl btn-pl-accent">{{ $slide->button_label }}</a>
                           @endif
                           @if ($slide->button_label && $buttonUrl)
                              <a href="{{ $dashboardUrl }}" class="btn-pl btn-pl-ghost">{{ $dashboardLabel }}</a>
                           @elseif ($slide->secondary_button_label && $slide->secondary_button_url)
                              <a href="{{ $slide->secondary_button_url }}" class="btn-pl btn-pl-ghost">{{ $slide->secondary_button_label }}</a>
                              <a href="{{ $dashboardUrl }}" class="btn-pl btn-pl-light">{{ $dashboardLabel }}</a>
                           @else
                              <a href="{{ $dashboardUrl }}" class="btn-pl btn-pl-accent">{{ $dashboardLabel }}</a>
                              <a href="{{ route('landing.profile') }}" class="btn-pl btn-pl-ghost">Profil Universitas</a>
                           @endif
                        </div>
                        @if ($useFallback)
                           <p class="pl-hero-credit">{{ $fallback['credit'] }}</p>
                        @endif
                     </div>
                  </div>
               </div>
            @endforeach
         </div>

         @if ($slides->count() > 1)
            <div class="pl-hero-controls">
               <button class="carousel-control-prev position-static" type="button" data-bs-target="#landingHero" data-bs-slide="prev" aria-label="Slide sebelumnya">
                  <i class="ri-arrow-left-line" aria-hidden="true"></i>
               </button>
               <button class="carousel-control-next position-static" type="button" data-bs-target="#landingHero" data-bs-slide="next" aria-label="Slide berikutnya">
                  <i class="ri-arrow-right-line" aria-hidden="true"></i>
               </button>
            </div>
         @endif
      </div>
   @else
      <div class="container">
         <div class="pl-hero-content">
            <span class="pl-eyebrow">{{ $siteName }}</span>
            <h1 class="pl-hero-title">{{ $siteName }}</h1>
            @if ($tagline)
               <p class="pl-hero-subtitle">{{ $tagline }}</p>
            @endif
            @if (get_setting('landing.description'))
               <p class="pl-hero-desc">{{ get_setting('landing.description') }}</p>
            @endif
            <div class="pl-hero-actions">
               <a href="{{ $dashboardUrl }}" class="btn-pl btn-pl-accent">{{ $dashboardLabel }}</a>
               <a href="{{ route('landing.profile') }}" class="btn-pl btn-pl-ghost">Profil Universitas</a>
            </div>
         </div>
      </div>
   @endif
</section>
