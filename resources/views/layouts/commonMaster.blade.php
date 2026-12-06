<!DOCTYPE html>
@php
   $menuFixed =
       $configData['layout'] === 'vertical'
           ? $menuFixed ?? ''
           : ($configData['layout'] === 'front'
               ? ''
               : $configData['headerType']);
   $navbarType =
       $configData['layout'] === 'vertical'
           ? $configData['navbarType']
           : ($configData['layout'] === 'front'
               ? 'layout-navbar-fixed'
               : '');
   $isFront = ($isFront ?? '') == true ? 'Front' : '';
   $contentLayout = isset($container) ? ($container === 'container-xxl' ? 'layout-compact' : 'layout-wide') : '';
@endphp

<html lang="{{ session()->get('locale') ?? app()->getLocale() }}"
   class="{{ $configData['style'] }}-style {{ $contentLayout ?? '' }} {{ $navbarType ?? '' }} {{ $menuFixed ?? '' }} {{ $menuCollapsed ?? '' }} {{ $menuFlipped ?? '' }} {{ $menuOffcanvas ?? '' }} {{ $footerFixed ?? '' }} {{ $customizerHidden ?? '' }}"
   dir="{{ $configData['textDirection'] }}" data-theme="{{ $configData['theme'] }}"
   data-assets-path="{{ asset('/assets') . '/' }}" data-base-url="{{ url('/') }}" data-framework="laravel"
   data-template="{{ $configData['layout'] . '-menu-' . $configData['themeOpt'] . '-' . $configData['styleOpt'] }}"
   data-style="{{ $configData['styleOptVal'] }}">

<head>
   <meta charset="utf-8" />
   <meta name="viewport"
      content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />

   <title>@yield('title') |
      {{ config('variables.templateName') ? config('variables.templateName') : 'Universitas Cokroaminoto Makassar' }} -
      {{ config('variables.templateSuffix') ? config('variables.templateSuffix') : '' }}</title>
   <meta name="description"
      content="{{ $__env->yieldContent('meta-description') ?: (config('variables.templateDescription') ?: '') }}" />
   <meta name="keywords"
      content="{{ config('variables.templateKeyword') ? config('variables.templateKeyword') : '' }}">
   <!-- laravel CRUD token -->
   <meta name="csrf-token" content="{{ csrf_token() }}">
   <!-- Canonical SEO -->
   <link rel="canonical" href="{{ !empty($isPublicLanding) ? url()->current() : (config('variables.productPage') ?: '') }}">
   <!-- Favicon -->
   <link rel="icon" type="image/x-icon"
      href="{{ config('variables.templateFavicon') ? asset('storage/' . config('variables.templateFavicon')) : asset('assets/img/favicon/favicon.ico') }}" />


   <!-- Include Styles -->
   <!-- $isFront is used to append the front layout styles only on the front layout otherwise the variable will be blank -->
   @include('layouts/sections/styles' . $isFront)

   <!-- Include Scripts for customizer, helper, analytics, config -->
   <!-- $isFront is used to append the front layout scriptsIncludes only on the front layout otherwise the variable will be blank -->
   @include('layouts/sections/scriptsIncludes' . $isFront)

   @if (empty($isPublicLanding))
      <!-- SIAKA compact layout (admin only): loaded last so a normal refresh uses the newest hashed CSS -->
      @vite(['resources/assets/css/siaka-compact.css'])
   @else
      <!-- Public landing assets -->
      <link rel="preconnect" href="https://fonts.googleapis.com">
      <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
      <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400..700;1,9..144,400..600&amp;display=swap" rel="stylesheet">
      @vite(['resources/css/design-tokens.css', 'resources/assets/css/landing/public-landing.css'])
      <meta property="og:type" content="website">
      <meta property="og:site_name" content="{{ get_setting('landing.site_name', config('variables.templateName')) }}">
      <meta property="og:title" content="@yield('title') | {{ get_setting('landing.site_name', config('variables.templateName')) }}">
      <meta property="og:description" content="{{ $__env->yieldContent('meta-description') ?: get_setting('landing.seo_description', get_setting('landing.description', '')) }}">
      <meta property="og:url" content="{{ url()->current() }}">
      @if (get_setting('landing.og_image'))
         <meta property="og:image" content="{{ asset('storage/'.get_setting('landing.og_image')) }}">
      @endif
      <meta name="twitter:card" content="summary_large_image">
      @php
         $ldAddress = get_setting('landing.contact_address', '');
         $ld = ['@context' => 'https://schema.org', '@type' => 'CollegeOrUniversity', 'name' => get_setting('landing.site_name', 'Universitas Cokroaminoto Makassar'), 'url' => url('/')];
         if ($ldAddress && ! str_contains(strtolower($ldAddress), 'belum terverifikasi')) {
             $ld['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $ldAddress, 'addressLocality' => 'Makassar', 'addressCountry' => 'ID'];
         }
         $ldSocials = array_values(array_filter([get_setting('landing.social_facebook', ''), get_setting('landing.social_instagram', ''), get_setting('landing.social_youtube', ''), get_setting('landing.social_x', ''), get_setting('landing.social_linkedin', '')]));
         if ($ldSocials) {
             $ld['sameAs'] = $ldSocials;
         }
      @endphp
      <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
   @endif
</head>

<body>

   <!-- Layout Content -->
   @yield('layoutContent')
   <!--/ Layout Content -->



   <!-- Include Scripts -->
   <!-- $isFront is used to append the front layout scripts only on the front layout otherwise the variable will be blank -->
   @include('layouts/sections/scripts' . $isFront)

</body>

</html>
