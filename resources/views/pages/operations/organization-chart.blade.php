@extends('layouts/layoutMaster')

@section('title', 'Struktur Organisasi')

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      @if (session('success'))
         <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif
      @if ($errors->any())
         <div class="alert alert-danger alert-dismissible fade show" role="alert"><strong>Struktur tidak valid:</strong><ul class="mb-0 mt-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
         <div>
            <h4 class="mb-1">Editor Struktur Organisasi</h4>
            <p class="text-muted mb-0">Seret kartu ke kartu parent lain, lalu konfirmasi pemindahan. Perubahan visual tidak tersimpan sebelum dikonfirmasi.</p>
         </div>
         <a href="{{ route('landing.organization-chart') }}" class="btn btn-outline-primary btn-sm" target="_blank"><i class="ri-eye-line me-1"></i>Preview Publik</a>
      </div>

      <form method="GET" action="{{ route('organization-chart.index') }}" class="card mb-3">
         <div class="card-body d-flex flex-wrap gap-2 align-items-end">
            <div style="min-width:280px;" class="flex-grow-1">
               <label class="form-label" for="period_id">Periode</label>
               <select class="form-select" id="period_id" name="period_id">
                  @foreach ($periods as $item)
                     <option value="{{ $item->id }}" @selected((string) $period?->id === (string) $item->id)>{{ $item->name }} ({{ $item->status }})</option>
                  @endforeach
               </select>
            </div>
            <button class="btn btn-primary btn-sm">Tampilkan</button>
            @if ($period && $canManage)
               <form action="{{ route('organization-periods.publish', $period) }}" method="POST" class="d-inline">@csrf<button class="btn btn-success btn-sm">Publikasikan Periode</button></form>
            @endif
         </div>
      </form>

      @if ($period && $canManage)
         <form action="{{ route('organization-periods.copy', $period) }}" method="POST" class="card mb-3">
            @csrf
            <div class="card-body">
               <h6>Salin Periode Ini</h6>
               <div class="row g-2 align-items-end">
                  <div class="col-md-5"><label class="form-label">Nama Periode Baru</label><input type="text" name="name" class="form-control" required placeholder="Contoh: Struktur Organisasi 2028–2032"></div>
                  <div class="col-md-3"><label class="form-label">Mulai</label><input type="date" name="start_date" class="form-control" required></div>
                  <div class="col-md-3"><label class="form-label">Selesai</label><input type="date" name="end_date" class="form-control"></div>
                  <div class="col-md-1"><button class="btn btn-outline-primary w-100">Salin</button></div>
               </div>
            </div>
         </form>
      @endif

      <div id="moveConfirmation" class="alert alert-warning d-none align-items-center justify-content-between gap-2 flex-wrap">
         <span id="moveConfirmationText">Pindahkan jabatan ini?</span>
         <span class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" id="cancelMove">Batal</button>
            <button type="button" class="btn btn-sm btn-warning" id="confirmMove">Simpan Pemindahan</button>
         </span>
      </div>

      <form id="moveForm" action="" method="POST" class="d-none">@csrf <input type="hidden" name="parent_id" id="moveParentId"></form>

      <div class="org-chart-viewport" id="orgViewport">
         <div class="org-chart-canvas" id="orgCanvas">
            @if ($period && $tree->isNotEmpty())
               @include('pages.public.partials.org-tree', ['nodes' => $tree, 'adminMode' => true])
            @else
               <div class="text-center text-muted py-5">Belum ada posisi pada periode ini. Tambahkan jabatan melalui menu Jabatan Organisasi.</div>
            @endif
         </div>
      </div>
   </div>
@endsection

@section('page-script')
   <script>
      (() => {
         const bar = document.getElementById('moveConfirmation');
         const text = document.getElementById('moveConfirmationText');
         const form = document.getElementById('moveForm');
         const parentInput = document.getElementById('moveParentId');
         let pending = null;

         document.querySelectorAll('[draggable="true"]').forEach(node => {
            node.addEventListener('dragstart', event => {
               event.dataTransfer.setData('text/plain', node.dataset.positionId);
               event.dataTransfer.effectAllowed = 'move';
            });
            node.addEventListener('dragover', event => { event.preventDefault(); node.classList.add('drag-over'); });
            node.addEventListener('dragleave', () => node.classList.remove('drag-over'));
            node.addEventListener('drop', event => {
               event.preventDefault();
               node.classList.remove('drag-over');
               const movingId = event.dataTransfer.getData('text/plain');
               const targetId = node.dataset.positionId;
               if (!movingId || movingId === targetId) return;
               pending = { movingId, targetId };
               text.textContent = 'Pindahkan jabatan terpilih menjadi bawahan jabatan ini?';
               bar.classList.remove('d-none');
               bar.classList.add('d-flex');
            });
         });

         document.getElementById('cancelMove')?.addEventListener('click', () => {
            pending = null;
            bar.classList.add('d-none');
            bar.classList.remove('d-flex');
         });

         document.getElementById('confirmMove')?.addEventListener('click', () => {
            if (!pending) return;
            form.action = '/organization-chart/' + pending.movingId + '/move';
            parentInput.value = pending.targetId;
            form.submit();
         });
      })();
   </script>
@endsection
