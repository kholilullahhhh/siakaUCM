@extends('layouts/layoutMaster')

@section('title', $title)

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      <div class="mb-4">
         <h4 class="mb-1">{{ $title }}</h4>
         <p class="text-muted mb-0">Pilih mahasiswa untuk melihat transkrip dinamis dari nilai published.</p>
      </div>

      <div class="card mb-4">
         <div class="card-body">
            <form method="GET" action="{{ route('transcripts.index') }}" class="row g-3 align-items-end">
               <div class="col-md-8">
                  <label class="form-label" for="student_id">Mahasiswa</label>
                  <select class="form-select" id="student_id" name="student_id" required>
                     <option value="">Pilih mahasiswa</option>
                     @foreach ($students as $student)
                        <option value="{{ $student->id }}" @selected((string) $selectedStudentId === (string) $student->id)>{{ $student->nim }} — {{ $student->name }} ({{ $student->studyProgram?->name }})</option>
                     @endforeach
                  </select>
               </div>
               <div class="col-md-4 d-flex gap-2">
                  <button type="submit" class="btn btn-primary">Lihat Transkrip</button>
                  <a href="{{ route('transcripts.index') }}" class="btn btn-outline-secondary">Reset</a>
               </div>
            </form>
         </div>
      </div>

      @if ($student && $transcript)
         <div class="card">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
               <div>
                  <h5 class="mb-1">{{ $student->name }}</h5>
                  <p class="text-muted mb-0"><code>{{ $student->nim }}</code> · {{ $transcript['total_sks'] }} SKS dihitung · IPK {{ number_format((float) $transcript['ipk'], 2) }}</p>
               </div>
               <a href="{{ route('transcripts.show', $student) }}" class="btn btn-primary">Buka Transkrip</a>
            </div>
         </div>
      @endif
   </div>
@endsection
