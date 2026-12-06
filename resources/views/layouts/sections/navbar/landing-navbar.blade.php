@php
   $siteName = get_setting('landing.site_name', 'Universitas Cokroaminoto Makassar:UCM');
   $tagline = get_setting('landing.tagline', 'Sistem Informasi Akademik');
   $logoSetting = config('variables.templateLogo');
@endphp
<nav class="navbar navbar-expand-lg pl-header sticky-top" aria-label="Navigasi utama">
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
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#landingNavbar" aria-controls="landingNavbar" aria-expanded="false" aria-label="Buka navigasi">
         <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse pl-nav-wrap" id="landingNavbar">
         <ul class="navbar-nav pl-nav mx-auto mb-2 mb-lg-0">
            @include('layouts.sections.navbar.partials.landing-nav-items', ['items' => $navigation ?? collect()])
         </ul>
         <div class="d-flex gap-2 mt-3 mt-lg-0">
            @auth
               <a href="{{ route('dashboard') }}" class="btn-pl btn-pl-primary btn-pl-sm text-decoration-none"><i class="ri-dashboard-line" aria-hidden="true"></i>Dashboard</a>
            @else
               <a href="{{ route('login') }}" class="btn-pl btn-pl-primary btn-pl-sm text-decoration-none"><i class="ri-login-box-line" aria-hidden="true"></i>Masuk SIAKA</a>
            @endauth
         </div>
      </div>
   </div>
</nav>
