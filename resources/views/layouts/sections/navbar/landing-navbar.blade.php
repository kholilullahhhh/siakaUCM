@php
   $siteName = get_setting('landing.site_name', 'Universitas Cokroaminoto Makassar:UCM');
   $tagline = get_setting('landing.tagline', 'Sistem Informasi Akademik');
   $logoSetting = config('variables.templateLogo');
@endphp
<nav class="navbar navbar-expand-lg fixed-top pl-header" aria-label="Navigasi utama">
   <div class="container">
      <a class="navbar-brand pl-brand d-flex align-items-center gap-2" href="{{ route('landing.home') }}" aria-label="{{ $siteName }} — Beranda">
         @if ($logoSetting)
            <img src="{{ asset('storage/'.$logoSetting) }}" alt="Logo {{ $siteName }}">
         @else
            <span class="pl-brand-mark" aria-hidden="true">UCM</span>
         @endif
         <span>
            <span class="pl-brand-name">{{ $siteName }}</span>
            @if ($tagline)
               <span class="pl-brand-tag">{{ $tagline }}</span>
            @endif
         </span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#landingNavbar" aria-controls="landingNavbar" aria-expanded="false" aria-label="Buka navigasi">
         <span class="navbar-toggler-icon"></span>
      </button>
      <div class="offcanvas-lg offcanvas-end" tabindex="-1" id="landingNavbar" aria-labelledby="landingNavbarLabel">
         <div class="offcanvas-header d-lg-none">
            <span id="landingNavbarLabel" class="fw-semibold">Menu</span>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#landingNavbar" aria-label="Tutup navigasi"></button>
         </div>
         <div class="offcanvas-body pl-nav-wrap d-lg-flex align-items-lg-center flex-lg-grow-1">
            <ul class="navbar-nav pl-nav mx-auto mb-2 mb-lg-0">
               @include('layouts.sections.navbar.partials.landing-nav-items', ['items' => $navigation ?? collect()])
            </ul>
            <div class="d-flex gap-2 mt-3 mt-lg-0 text-nowrap">
               @auth
                  <x-ui.button size="sm" :href="route('dashboard')"><i class="ri-dashboard-line" aria-hidden="true"></i>Dashboard</x-ui.button>
               @else
                  <x-ui.button variant="accent" size="sm" :href="route('landing.contact')"><i class="ri-graduation-cap-line" aria-hidden="true"></i>Daftar Sekarang</x-ui.button>
                  <x-ui.button size="sm" :href="route('login')"><i class="ri-login-box-line" aria-hidden="true"></i>Masuk SIAKA</x-ui.button>
               @endauth
            </div>
         </div>
      </div>
   </div>
</nav>
