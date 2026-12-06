@php
   $configData = Helper::appClasses();
   $configData['hasCustomizer'] = false;
   $configData['displayCustomizer'] = false;
   $isFront = true;
   $isPublicLanding = true;
@endphp

@extends('layouts/commonMaster')

@section('layoutContent')
   <div class="public-landing {{ request()->routeIs('landing.home') ? '' : 'pl-light-page' }}">
      <div class="pl-scroll-progress" id="plScrollProgress" aria-hidden="true"></div>
      <a class="pl-skip-link" href="#konten">Lewati ke konten utama</a>
      <x-ui.navbar :navigation="$navigation ?? collect()" />
      <main id="konten" tabindex="-1">
         @yield('content')
      </main>
      <x-ui.footer />
      @php $waNumber = preg_replace('/[^0-9]/', '', (string) get_setting('landing.contact_whatsapp', '')); @endphp
      @if ($waNumber)
         <a class="pl-wa-float" href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode('Halo, saya ingin bertanya tentang Universitas Cokroaminoto Makassar.') }}" target="_blank" rel="noopener" aria-label="Chat WhatsApp kampus"><i class="ri-whatsapp-line" aria-hidden="true"></i></a>
      @endif
      @vite(['resources/assets/js/landing/public-landing.js'])
   </div>
@endsection
