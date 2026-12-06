@extends('layouts/layoutMaster')

@section('title', $title)

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      @if (session('success'))
         <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div>
            <h4 class="mb-1">{{ $title }}</h4>
            <p class="text-muted mb-0">Kelola teks situs publik. Perubahan langsung tersimpan sebagai pengaturan aktif.</p>
         </div>
      </div>

      <ul class="nav nav-pills mb-3">
         @foreach ($groups as $key => $label)
            <li class="nav-item">
               <a class="nav-link {{ $group === $key ? 'active' : '' }}" href="{{ route('landing-settings.index', ['group' => $key]) }}">{{ $label }}</a>
            </li>
         @endforeach
      </ul>

      <div class="card">
         <div class="card-body">
            <form action="{{ route('landing-settings.update') }}" method="POST">
               @csrf
               <input type="hidden" name="group" value="{{ $group }}">
               <div class="row">
                  @foreach ($fields as $key => $field)
                     <div class="col-md-6 mb-3">
                        <label class="form-label" for="setting-{{ $key }}">{{ $field['label'] }}</label>
                        @if ($field['type'] === 'textarea')
                           <textarea class="form-control @error($key) is-invalid @enderror" id="setting-{{ $key }}" name="{{ $key }}" rows="3">{{ old($key, get_setting($key, '')) }}</textarea>
                        @else
                           <input type="{{ $field['type'] }}" class="form-control @error($key) is-invalid @enderror" id="setting-{{ $key }}" name="{{ $key }}" value="{{ old($key, get_setting($key, '')) }}">
                        @endif
                        @error($key)<div class="invalid-feedback">{{ $message }}</div>@enderror
                     </div>
                  @endforeach
               </div>
               <div class="d-flex justify-content-end">
                  <button type="submit" class="btn btn-primary"><i class="ri-save-line me-1"></i>Simpan Pengaturan</button>
               </div>
            </form>
         </div>
      </div>
   </div>
@endsection
