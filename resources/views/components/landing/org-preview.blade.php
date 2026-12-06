@props(['period', 'leaders'])
@if ($period && $leaders->isNotEmpty())
   <section class="pl-section pl-section-alt" aria-labelledby="org-preview-title">
      <div class="container">
         <x-landing.section-heading
            eyebrow="Struktur Organisasi"
            title="Pimpinan Universitas"
            :url="route('landing.organization-chart')"
            link-label="Struktur lengkap" />
         <p class="pl-meta mb-4">{{ $period->name }} · {{ $period->start_date?->format('d M Y') }} — {{ $period->end_date?->format('d M Y') ?? 'Sekarang' }}</p>
         <div class="row g-3">
            @foreach ($leaders as $leader)
               @php
                  $position = $leader['position'];
                  $person = $leader['person'];
                  $initials = $person ? collect(preg_split('/\s+/', trim($person->display_name)))->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('') : '';
               @endphp
               <div class="col-md-6 col-xl-3">
                  <div class="pl-card pl-org-leader" data-reveal>
                     @if ($person?->photo)
                        <img src="{{ asset('storage/'.$person->photo) }}" alt="{{ $person->display_name }}">
                     @else
                        <span class="pl-org-avatar" aria-hidden="true">{{ $initials ?: 'UCM' }}</span>
                     @endif
                     <h3 class="pl-card-title mb-1">{{ $position->position_name }}</h3>
                     <p class="pl-card-text mb-0">{{ $person?->display_name ?? 'Belum terverifikasi' }}</p>
                  </div>
               </div>
            @endforeach
         </div>
      </div>
   </section>
@endif
