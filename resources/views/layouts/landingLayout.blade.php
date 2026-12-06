@php
   $configData = Helper::appClasses();
   $configData['hasCustomizer'] = false;
   $configData['displayCustomizer'] = false;
   $isFront = true;
   $isPublicLanding = true;
@endphp

@extends('layouts/commonMaster')

@section('layoutContent')
   <div class="public-landing">
      <a class="pl-skip-link" href="#konten">Lewati ke konten utama</a>
      @include('layouts/sections/navbar/landing-navbar')
      <main id="konten" tabindex="-1">
         @yield('content')
      </main>
      @include('layouts/sections/footer/landing-footer')
      @vite(['resources/assets/js/landing/public-landing.js'])
   </div>
@endsection
