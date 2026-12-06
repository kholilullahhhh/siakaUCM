@extends('layouts/layoutMaster')

@section('title', 'Tambah KRS')

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div>
            <h4 class="mb-1">Tambah KRS</h4>
            <p class="text-muted mb-0">KRS dibuat sebagai draft. Dosen wali terisi otomatis dari penugasan tahun akademik semester.</p>
         </div>
         <a href="{{ route('study-plan-cards.index') }}" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Kembali</a>
      </div>
      <div class="card">
         <div class="card-body">
            <form action="{{ route('study-plan-cards.store') }}" method="POST">
               @csrf
               <div class="row">
                  <div class="col-md-6 mb-4">
                     <label class="form-label" for="student_id">Mahasiswa <span class="text-danger">*</span></label>
                     <select class="form-select @error('student_id') is-invalid @enderror" id="student_id" name="student_id" required>
                        <option value="">Pilih mahasiswa</option>
                        @foreach ($students as $student)
                           <option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->nim }} — {{ $student->name }}</option>
                        @endforeach
                     </select>
                     @error('student_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-md-6 mb-4">
                     <label class="form-label" for="semester_id">Semester <span class="text-danger">*</span></label>
                     <select class="form-select @error('semester_id') is-invalid @enderror" id="semester_id" name="semester_id" required>
                        <option value="">Pilih semester</option>
                        @foreach ($semesters as $semester)
                           <option value="{{ $semester->id }}" @selected((string) old('semester_id') === (string) $semester->id)>{{ $semester->name }}</option>
                        @endforeach
                     </select>
                     @error('semester_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-md-6 mb-4">
                     <label class="form-label" for="academic_advisor_id">Dosen Wali (Opsional)</label>
                     <select class="form-select @error('academic_advisor_id') is-invalid @enderror" id="academic_advisor_id" name="academic_advisor_id">
                        <option value="">Otomatis dari penugasan dosen wali</option>
                        @foreach ($lecturers as $lecturer)
                           <option value="{{ $lecturer->id }}" @selected((string) old('academic_advisor_id') === (string) $lecturer->id)>{{ $lecturer->name }}</option>
                        @endforeach
                     </select>
                     @error('academic_advisor_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
               </div>
               <div class="d-flex justify-content-end gap-2">
                  <a href="{{ route('study-plan-cards.index') }}" class="btn btn-outline-secondary">Batal</a>
                  <button type="submit" class="btn btn-primary"><i class="ri-save-line me-1"></i>Buat Draft KRS</button>
               </div>
            </form>
         </div>
      </div>
   </div>
@endsection
