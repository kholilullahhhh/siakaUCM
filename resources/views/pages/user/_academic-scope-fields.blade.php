@php
   $selectedFaculty = old('faculty_id', $user->faculty_id ?? null);
   $selectedStudyProgram = old('study_program_id', $user->study_program_id ?? null);
@endphp

<div class="col-md-6 mb-4">
   <div class="form-floating form-floating-outline">
      <select class="form-select @error('faculty_id') is-invalid @enderror" id="faculty_id" name="faculty_id">
         <option value="">Tidak ditentukan</option>
         @foreach ($faculties as $faculty)
            <option value="{{ $faculty->id }}" @selected((string) $selectedFaculty === (string) $faculty->id)>
               {{ $faculty->name }}
            </option>
         @endforeach
      </select>
      <label for="faculty_id">Fakultas (opsional)</label>
      @error('faculty_id')
         <div class="invalid-feedback">{{ $message }}</div>
      @enderror
      <div class="form-text">Digunakan untuk scope admin fakultas.</div>
   </div>
</div>

<div class="col-md-6 mb-4">
   <div class="form-floating form-floating-outline">
      <select class="form-select @error('study_program_id') is-invalid @enderror" id="study_program_id"
         name="study_program_id">
         <option value="">Tidak ditentukan</option>
         @foreach ($studyPrograms as $studyProgram)
            <option value="{{ $studyProgram->id }}" @selected((string) $selectedStudyProgram === (string) $studyProgram->id)>
               {{ $studyProgram->name }}{{ $studyProgram->faculty ? ' - ' . $studyProgram->faculty->name : '' }}
            </option>
         @endforeach
      </select>
      <label for="study_program_id">Program Studi (opsional)</label>
      @error('study_program_id')
         <div class="invalid-feedback">{{ $message }}</div>
      @enderror
      <div class="form-text">Digunakan untuk scope admin program studi.</div>
   </div>
</div>
