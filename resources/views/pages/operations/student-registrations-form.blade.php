@extends('layouts/layoutMaster')

@section('title', ($data ? 'Edit ' : 'Tambah ') . $title)

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div>
            <h4 class="mb-1">{{ $data ? 'Edit' : 'Tambah' }} {{ $title }}</h4>
            <p class="text-muted mb-0">Syarat registrasi awal: mahasiswa aktif dan periode registrasi semester dibuka.</p>
         </div>
         <a href="{{ route('student-registrations.index') }}" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Kembali</a>
      </div>

      <div class="card">
         <div class="card-body">
            <form action="{{ $data ? route('student-registrations.update', $data) : route('student-registrations.store') }}" method="POST">
               @csrf
               @if ($data) @method('PUT') @endif
               <div class="row">
                  <div class="col-md-6 mb-4">
                     <label class="form-label" for="student_id">Mahasiswa <span class="text-danger">*</span></label>
                     <select class="form-select @error('student_id') is-invalid @enderror" id="student_id" name="student_id" required>
                        <option value="">Pilih mahasiswa</option>
                        @foreach ($students as $student)
                           <option value="{{ $student->id }}" @selected((string) old('student_id', $data?->student_id) === (string) $student->id)>
                              {{ $student->nim }} — {{ $student->name }} ({{ $student->studyProgram?->name }})
                           </option>
                        @endforeach
                     </select>
                     @error('student_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-md-6 mb-4">
                     <label class="form-label" for="semester_id">Semester <span class="text-danger">*</span></label>
                     <select class="form-select @error('semester_id') is-invalid @enderror" id="semester_id" name="semester_id" required>
                        <option value="">Pilih semester</option>
                        @foreach ($semesters as $semester)
                           <option value="{{ $semester->id }}" @selected((string) old('semester_id', $data?->semester_id) === (string) $semester->id)>{{ $semester->name }}</option>
                        @endforeach
                     </select>
                     @error('semester_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 mb-4">
                     <label class="form-label" for="notes">Keterangan</label>
                     <textarea class="form-control" id="notes" name="notes" rows="3">{{ old('notes', $data?->notes) }}</textarea>
                  </div>
               </div>
               <div class="d-flex justify-content-end gap-2">
                  <a href="{{ route('student-registrations.index') }}" class="btn btn-outline-secondary">Batal</a>
                  <button type="submit" class="btn btn-primary"><i class="ri-save-line me-1"></i>{{ $data ? 'Simpan Perubahan' : 'Simpan' }}</button>
               </div>
            </form>
         </div>
      </div>
   </div>
@endsection
