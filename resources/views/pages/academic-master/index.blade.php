@extends('layouts/layoutMaster')

@section('title', $title)

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      @if (session('success'))
         <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
            <i class="ri-checkbox-circle-line me-2 ri-22px"></i>
            <span>{{ session('success') }}</span>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
         </div>
      @endif

      @if (session('error'))
         <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center" role="alert">
            <i class="ri-error-warning-line me-2 ri-22px"></i>
            <span>{{ session('error') }}</span>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
         </div>
      @endif

      @if ($errors->any())
         <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="ri-error-warning-line me-2"></i>
            <strong>Periksa kembali data yang diisi.</strong>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
         </div>
      @endif

      @if (session('import_errors'))
         <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="ri-error-warning-line me-2"></i>
            <strong>Sebagian baris tidak diimpor:</strong>
            <ul class="mb-0 mt-2">
               @foreach (session('import_errors') as $importError)
                  <li>{{ $importError }}</li>
               @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
         </div>
      @endif

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div>
            <h4 class="mb-1">{{ $title }}</h4>
            <p class="text-muted mb-0">{{ $description }}</p>
         </div>
         <div class="d-flex align-items-center gap-2">
            <nav aria-label="breadcrumb">
               <ol class="breadcrumb mb-0">
                  <li class="breadcrumb-item"><a href="{{ url('/') }}">Dashboard</a></li>
                  <li class="breadcrumb-item">Master Akademik</li>
                  <li class="breadcrumb-item active" aria-current="page">{{ $title }}</li>
               </ol>
            </nav>
            @if (\Illuminate\Support\Facades\Route::has($route . '.export.excel'))
               <a href="{{ route($route . '.export.excel', request()->query()) }}" class="btn btn-success">
                  <i class="ri-file-excel-2-line me-1"></i> Export
               </a>
            @endif
            @if (\Illuminate\Support\Facades\Route::has($route . '.import.excel'))
               <form action="{{ route($route . '.import.excel') }}" method="POST" enctype="multipart/form-data"
                  class="d-flex gap-2">
                  @csrf
                  <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                  <button type="submit" class="btn btn-outline-primary text-nowrap">
                     <i class="ri-upload-2-line me-1"></i> Import
                  </button>
               </form>
            @endif
            @if (\Illuminate\Support\Facades\Route::has($route . '.create'))
               <a href="{{ route($route . '.create') }}" class="btn btn-primary">
                  <i class="ri-add-line me-1"></i> Tambah
               </a>
            @endif
         </div>
      </div>

      @if (!empty($filters))
         <div class="card mb-4">
            <div class="card-body">
               <form action="{{ route($route . '.index') }}" method="GET" class="row g-3 align-items-end">
                  @foreach ($filters as $filter)
                     <div class="col-md-{{ $filter['col'] ?? 3 }}">
                        <label class="form-label" for="filter-{{ $filter['name'] }}">{{ $filter['label'] }}</label>
                        @if (($filter['type'] ?? 'text') === 'select')
                           <select class="form-select" id="filter-{{ $filter['name'] }}"
                              name="{{ $filter['name'] }}">
                              <option value="">Semua</option>
                              @foreach ($filter['options'] ?? [] as $optionValue => $optionLabel)
                                 <option value="{{ $optionValue }}"
                                    @selected((string) ($filterValues[$filter['name']] ?? '') === (string) $optionValue)>
                                    {{ $optionLabel }}</option>
                              @endforeach
                           </select>
                        @else
                           <input type="text" class="form-control" id="filter-{{ $filter['name'] }}"
                              name="{{ $filter['name'] }}" value="{{ $filterValues[$filter['name']] ?? '' }}"
                              placeholder="{{ $filter['placeholder'] ?? '' }}">
                        @endif
                     </div>
                  @endforeach
                  <div class="col-md-3 d-flex gap-2">
                     <button type="submit" class="btn btn-primary">
                        <i class="ri-search-line me-1"></i> Filter
                     </button>
                     <a href="{{ route($route . '.index') }}" class="btn btn-outline-secondary">Reset</a>
                  </div>
               </form>
            </div>
         </div>
      @endif

      <div class="card">
         <div class="card-header border-bottom">
            <div class="d-flex justify-content-between align-items-center">
               <h5 class="card-title mb-0">Daftar {{ $title }}</h5>
               <span class="badge bg-label-secondary">{{ $data->count() }} data</span>
            </div>
         </div>
         <div class="table-responsive">
            <table class="table table-hover mb-0">
               <thead class="table-light">
                  <tr>
                     <th style="width: 60px;">#</th>
                     @foreach ($columns as $column)
                        <th>{{ $column['label'] }}</th>
                     @endforeach
                     <th class="text-center" style="width: 130px;">Aksi</th>
                  </tr>
               </thead>
               <tbody>
                  @forelse ($data as $index => $item)
                     <tr>
                        <td>{{ $index + 1 }}</td>
                        @foreach ($columns as $column)
                           @php
                              $value = data_get($item, $column['field']);
                              $type = $column['type'] ?? 'text';
                           @endphp
                           <td>
                              @switch($type)
                                 @case('code')
                                    <code>{{ $value ?: '-' }}</code>
                                 @break

                                 @case('boolean')
                                    <span class="badge {{ $value ? 'bg-label-success' : 'bg-label-secondary' }}">
                                       {{ $value ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                 @break

                                 @case('date')
                                    {{ $value ? \Illuminate\Support\Carbon::parse($value)->format('d M Y') : '-' }}
                                 @break

                                 @case('badge')
                                    @php $badgeLabel = $column['labels'][$value] ?? $value; @endphp
                                    <span class="badge bg-label-info">{{ $badgeLabel ?: '-' }}</span>
                                 @break

                                 @case('number')
                                    {{ $value ?? '-' }}
                                 @break

                                 @default
                                    {{ $value ?: '-' }}
                              @endswitch
                           </td>
                        @endforeach
                        <td class="text-center">
                           <div class="d-flex justify-content-center gap-1 flex-wrap">
                               @if (\Illuminate\Support\Facades\Route::has($route . '.publish') && isset($item->status))
                                  @if ($item->status !== 'published')
                                     <form action="{{ route($route . '.publish', $item) }}" method="POST">@csrf<button type="submit" class="btn btn-sm btn-success" title="Publikasikan"><i class="ri-upload-line"></i></button></form>
                                  @else
                                     <form action="{{ route($route . '.unpublish', $item) }}" method="POST">@csrf<button type="submit" class="btn btn-sm btn-warning" title="Kembalikan ke draft"><i class="ri-download-line"></i></button></form>
                                  @endif
                                  <form action="{{ route($route . '.archive', $item) }}" method="POST" onsubmit="return confirm('Arsipkan konten ini?')">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary" title="Arsipkan"><i class="ri-archive-line"></i></button></form>
                               @endif
                              @if (\Illuminate\Support\Facades\Route::has($route . '.edit'))<a href="{{ route($route . '.edit', $item) }}"
                                 class="btn btn-sm btn-icon btn-text-primary" data-bs-toggle="tooltip" title="Edit">
                                 <i class="ri-pencil-line ri-20px"></i>@endif
                              </a>
                              @if (\Illuminate\Support\Facades\Route::has($route . '.destroy'))<form action="{{ route($route . '.destroy', $item) }}" method="POST" class="d-inline"
                                 onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                                 @csrf
                                 @method('DELETE')
                                 <button type="submit" class="btn btn-sm btn-icon btn-text-danger"
                                    data-bs-toggle="tooltip" title="Hapus">
                                    <i class="ri-delete-bin-line ri-20px"></i>@endif
                                 </button>
                              </form>
                           </div>
                        </td>
                     </tr>
                  @empty
                     <tr>
                        <td colspan="{{ count($columns) + 2 }}" class="text-center py-5">
                           <div class="text-muted">
                              <i class="ri-file-search-line ri-3x mb-2 d-block"></i>
                              <p class="mb-2">Belum ada data {{ strtolower($title) }}.</p>
                              @if (\Illuminate\Support\Facades\Route::has($route . '.create'))
                                 <a href="{{ route($route . '.create') }}" class="btn btn-sm btn-primary">
                                    <i class="ri-add-line me-1"></i> Tambah data pertama
                                 </a>
                              @endif
                           </div>
                        </td>
                     </tr>
                  @endforelse
               </tbody>
            </table>
         </div>
      </div>
   </div>
@endsection

@section('page-script')
   <script>
      document.addEventListener('DOMContentLoaded', function() {
         document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function(element) {
            new bootstrap.Tooltip(element);
         });
      });
   </script>
@endsection
