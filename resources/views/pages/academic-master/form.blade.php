@extends('layouts/layoutMaster')

@section('title', ($data ? 'Edit ' : 'Tambah ') . $title)

@section('vendor-style')
   @vite(['resources/assets/vendor/libs/quill/editor.scss'])
@endsection

@section('content')
   @php
      $isEdit = $data !== null;
      $action = $isEdit ? route($route . '.update', $data) : route($route . '.store');
   @endphp

   <div class="container-xxl flex-grow-1 container-p-y">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div>
            <h4 class="mb-1">{{ $isEdit ? 'Edit' : 'Tambah' }} {{ $title }}</h4>
            <p class="text-muted mb-0">{{ $description }}</p>
         </div>
         <a href="{{ route($route . '.index') }}" class="btn btn-outline-secondary">
            <i class="ri-arrow-left-line me-1"></i> Kembali
         </a>
      </div>

      <div class="card">
         <div class="card-header border-bottom">
            <h5 class="card-title mb-0">Form {{ $isEdit ? 'Edit' : 'Tambah' }} {{ $title }}</h5>
         </div>
         <div class="card-body">
            <form action="{{ $action }}" method="POST" enctype="multipart/form-data">
               @csrf
               @if ($isEdit)
                  @method('PUT')
               @endif

               <div class="row">
                  @foreach ($fields as $field)
                     @php
                        $name = $field['name'];
                        $type = $field['type'] ?? 'text';
                        $col = $field['col'] ?? 6;
                        $required = $field['required'] ?? false;
                        $value = old($name, $isEdit ? data_get($data, $name) : ($field['default'] ?? null));

                        if ($type === 'date' && $value instanceof \DateTimeInterface) {
                            $value = $value->format('Y-m-d');
                        }
                     @endphp

                     @if ($type === 'checkbox')
                        <div class="col-12 mb-4">
                           <div class="form-check form-switch">
                              <input class="form-check-input" type="checkbox" role="switch" id="{{ $name }}"
                                 name="{{ $name }}" value="1" @checked(filter_var($value, FILTER_VALIDATE_BOOLEAN))>
                              <label class="form-check-label" for="{{ $name }}">{{ $field['label'] }}</label>
                           </div>
                           @if (!empty($field['help']))
                              <div class="form-text">{{ $field['help'] }}</div>
                           @endif
                           @error($name)
                              <div class="text-danger small mt-1">{{ $message }}</div>
                           @enderror
                        </div>
                     @else
                        <div class="col-md-{{ $col }} mb-4">
                           <label class="form-label" for="{{ $name }}">
                              {{ $field['label'] }}
                              @if ($required)
                                 <span class="text-danger">*</span>
                              @endif
                           </label>

                           @if ($type === 'file')
                              <input type="file" class="form-control @error($name) is-invalid @enderror"
                                 id="{{ $name }}" name="{{ $name }}" accept="{{ $field['accept'] ?? 'image/*' }}">
                              @if ($value)
                                 <div class="form-text">File saat ini: {{ $value }}</div>
                              @endif
                           @elseif ($type === 'textarea')
                              <textarea class="form-control {{ $field['class'] ?? '' }} @error($name) is-invalid @enderror" id="{{ $name }}"
                                 name="{{ $name }}" rows="{{ $field['rows'] ?? 3 }}"
                                 placeholder="{{ $field['placeholder'] ?? '' }}" @required($required)>{{ $value }}</textarea>
                           @elseif ($type === 'select')
                              <select class="form-select @error($name) is-invalid @enderror" id="{{ $name }}"
                                 name="{{ $name }}" @required($required)>
                                 <option value="">{{ $field['placeholder'] ?? 'Pilih ' . $field['label'] }}</option>
                                 @foreach ($field['options'] ?? [] as $optionValue => $optionLabel)
                                    <option value="{{ $optionValue }}"
                                       @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                                 @endforeach
                              </select>
                           @else
                              <input type="{{ $type }}" class="form-control @error($name) is-invalid @enderror"
                                 id="{{ $name }}" name="{{ $name }}" value="{{ $value }}"
                                 placeholder="{{ $field['placeholder'] ?? '' }}"
                                 @if (!empty($field['min'])) min="{{ $field['min'] }}" @endif
                                 @if (!empty($field['max'])) max="{{ $field['max'] }}" @endif
                                 @if (!empty($field['step'])) step="{{ $field['step'] }}" @endif
                                 @required($required)>
                           @endif

                           @if (!empty($field['help']))
                              <div class="form-text">{{ $field['help'] }}</div>
                           @endif
                           @error($name)
                              <div class="invalid-feedback">{{ $message }}</div>
                           @enderror
                        </div>
                     @endif
                  @endforeach
               </div>

               <div class="d-flex justify-content-end gap-2 mt-2">
                  <a href="{{ route($route . '.index') }}" class="btn btn-outline-secondary">Batal</a>
                  <button type="submit" class="btn btn-primary">
                     <i class="ri-save-line me-1"></i> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan' }}
                  </button>
               </div>
            </form>
         </div>
      </div>
   </div>
@endsection

@section('page-script')
   @vite(['resources/assets/vendor/libs/quill/quill.js'])
   <script>
      window.addEventListener('load', function () {
         if (!window.Quill) return;
         document.querySelectorAll('.quill-editor').forEach(function (textarea) {
            const container = document.createElement('div');
            container.innerHTML = textarea.value;
            textarea.style.display = 'none';
            textarea.parentNode.insertBefore(container, textarea);
            const editor = new Quill(container, { theme: 'snow' });
            const form = textarea.form;
            if (form) {
               form.addEventListener('submit', function () {
                  textarea.value = editor.root.innerHTML;
               });
            }
         });
      });
   </script>
@endsection
