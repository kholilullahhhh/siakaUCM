@forelse ($items as $item)
   @php
      $href = '#';
      if ($item->route_name && \Illuminate\Support\Facades\Route::has($item->route_name)) {
         $href = route($item->route_name);
      } elseif ($item->url) {
         $href = $item->url;
      }
      $isActive = $item->route_name && \Illuminate\Support\Facades\Route::has($item->route_name) && request()->routeIs($item->route_name);
   @endphp
   @if ($item->children->isNotEmpty())
      <li class="nav-item dropdown">
         <a class="nav-link dropdown-toggle {{ $isActive ? 'active' : '' }}" href="{{ $href }}" role="button" data-bs-toggle="dropdown" aria-expanded="false" @if ($isActive) aria-current="page" @endif>{{ $item->label }}</a>
         <ul class="dropdown-menu {{ $item->children->count() >= 3 ? 'pl-mega-menu' : '' }}">
            @include('layouts.sections.navbar.partials.landing-nav-items', ['items' => $item->children, 'inDropdown' => true])
         </ul>
      </li>
   @else
      <li class="nav-item">
         <a class="{{ ($inDropdown ?? false) ? 'dropdown-item' : 'nav-link' }} {{ $isActive ? 'active' : '' }}" href="{{ $href }}" @if ($isActive) aria-current="page" @endif @if ($item->target === '_blank') target="_blank" rel="noopener" @endif>{{ $item->label }}</a>
      </li>
   @endif
@empty
   <li class="nav-item"><a class="nav-link {{ request()->routeIs('landing.home') ? 'active' : '' }}" href="{{ route('landing.home') }}" @if (request()->routeIs('landing.home')) aria-current="page" @endif>Beranda</a></li>
   <li class="nav-item"><a class="nav-link {{ request()->routeIs('landing.profile') ? 'active' : '' }}" href="{{ route('landing.profile') }}" @if (request()->routeIs('landing.profile')) aria-current="page" @endif>Profil</a></li>
   <li class="nav-item"><a class="nav-link {{ request()->routeIs('landing.faculties.index') ? 'active' : '' }}" href="{{ route('landing.faculties.index') }}" @if (request()->routeIs('landing.faculties.index')) aria-current="page" @endif>Fakultas &amp; Prodi</a></li>
   <li class="nav-item"><a class="nav-link {{ request()->routeIs('landing.organization-chart') ? 'active' : '' }}" href="{{ route('landing.organization-chart') }}" @if (request()->routeIs('landing.organization-chart')) aria-current="page" @endif>Struktur Organisasi</a></li>
   <li class="nav-item"><a class="nav-link {{ request()->routeIs('landing.news.index') ? 'active' : '' }}" href="{{ route('landing.news.index') }}" @if (request()->routeIs('landing.news.index')) aria-current="page" @endif>Berita</a></li>
   <li class="nav-item"><a class="nav-link {{ request()->routeIs('landing.contact') ? 'active' : '' }}" href="{{ route('landing.contact') }}" @if (request()->routeIs('landing.contact')) aria-current="page" @endif>Kontak</a></li>
@endforelse
