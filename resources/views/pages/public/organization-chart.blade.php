@extends('layouts/landingLayout')

@section('title', 'Struktur Organisasi')

@section('content')
   @php
      $subtitle = $period
          ? $period->name.' · '.$period->start_date?->format('d M Y').' — '.($period->end_date?->format('d M Y') ?? 'Sekarang')
          : 'Struktur organisasi published belum tersedia.';
   @endphp
   <x-landing.page-hero
      title="Struktur Organisasi"
      :subtitle="$subtitle"
      :items="[['label' => 'Beranda', 'url' => route('landing.home')], ['label' => 'Struktur Organisasi']]" />

   <section class="pl-section">
      <div class="container-fluid px-3">
         <div class="org-chart-controls pl-card mb-3" data-reveal>
            <div class="pl-card-body flex-row flex-wrap align-items-center gap-2">
               <div class="input-group" style="max-width:320px;">
                  <span class="input-group-text" id="orgSearchLabel"><i class="ri-search-line" aria-hidden="true"></i></span>
                  <input type="text" class="form-control" id="orgSearch" placeholder="Cari jabatan atau pejabat" aria-labelledby="orgSearchLabel">
               </div>
               <select class="form-select" id="orgLevelFilter" style="max-width:210px;" aria-label="Filter tingkat organisasi">
                  <option value="">Semua tingkat</option>
                  @for($i = 0; $i <= 6; $i++)<option value="{{ $i }}">Tingkat {{ $i + 1 }}</option>@endfor
               </select>
               <div class="d-flex gap-1 flex-wrap ms-auto" role="group" aria-label="Kontrol tampilan bagan">
                  <button type="button" class="btn-pl btn-pl-outline btn-pl-sm" id="orgZoomOut" aria-label="Perkecil bagan">−</button>
                  <button type="button" class="btn-pl btn-pl-outline btn-pl-sm" id="orgZoomIn" aria-label="Perbesar bagan">+</button>
                  <button type="button" class="btn-pl btn-pl-outline btn-pl-sm" id="orgFit">Fit</button>
                  <button type="button" class="btn-pl btn-pl-outline btn-pl-sm" id="orgReset">Reset</button>
                  <button type="button" class="btn-pl btn-pl-outline btn-pl-sm" id="orgFullscreen" aria-label="Layar penuh"><i class="ri-fullscreen-line" aria-hidden="true"></i></button>
                  <button type="button" class="btn-pl btn-pl-primary btn-pl-sm" onclick="window.print()"><i class="ri-printer-line" aria-hidden="true"></i>Cetak</button>
               </div>
            </div>
         </div>

         <div class="org-chart-viewport" id="orgViewport">
            <div class="org-chart-canvas" id="orgCanvas">
               @if ($period && $tree->isNotEmpty())
                  @include('pages.public.partials.org-tree', ['nodes' => $tree, 'adminMode' => false])
               @else
                  <div class="text-center text-muted py-5">Struktur organisasi belum tersedia.</div>
               @endif
            </div>
         </div>
      </div>
   </section>
@endsection

@section('page-script')
   <script>
      (() => {
         const viewport = document.getElementById('orgViewport');
         const canvas = document.getElementById('orgCanvas');
         if (!viewport || !canvas) return;
         let scale = 1, x = 0, y = 0, dragging = false, startX = 0, startY = 0;
         const apply = () => { canvas.style.transform = `translate(${x}px, ${y}px) scale(${scale})`; };
         const fit = () => { scale = Math.min(1, (viewport.clientWidth - 32) / Math.max(canvas.scrollWidth, 1)); x = 0; y = 0; apply(); };
         document.getElementById('orgZoomIn')?.addEventListener('click', () => { scale = Math.min(2.5, scale + .15); apply(); });
         document.getElementById('orgZoomOut')?.addEventListener('click', () => { scale = Math.max(.3, scale - .15); apply(); });
         document.getElementById('orgFit')?.addEventListener('click', fit);
         document.getElementById('orgReset')?.addEventListener('click', () => { scale = 1; x = 0; y = 0; apply(); });
         document.getElementById('orgFullscreen')?.addEventListener('click', () => { viewport.requestFullscreen?.(); });
         viewport.addEventListener('pointerdown', event => { dragging = true; startX = event.clientX - x; startY = event.clientY - y; viewport.setPointerCapture(event.pointerId); });
         viewport.addEventListener('pointermove', event => { if (!dragging) return; x = event.clientX - startX; y = event.clientY - startY; apply(); });
         viewport.addEventListener('pointerup', () => { dragging = false; });
         document.getElementById('orgSearch')?.addEventListener('input', event => {
            const keyword = event.target.value.trim().toLowerCase();
            document.querySelectorAll('.org-tree-item').forEach(item => {
               const text = item.querySelector(':scope > .org-node')?.innerText.toLowerCase() || '';
               item.classList.toggle('org-search-hidden', keyword !== '' && !text.includes(keyword));
            });
         });
         document.getElementById('orgLevelFilter')?.addEventListener('change', event => {
            const level = event.target.value;
            document.querySelectorAll('.org-tree-item').forEach(item => {
               item.style.display = level === '' || item.dataset.level === level ? '' : 'none';
            });
         });
      })();
   </script>
@endsection
