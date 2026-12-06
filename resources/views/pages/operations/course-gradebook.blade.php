@extends('layouts/layoutMaster')

@section('title', 'Input Nilai')

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      @if (session('success'))
         <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif
      @if ($errors->any())
         <div class="alert alert-danger alert-dismissible fade show" role="alert"><strong>Periksa kembali nilai berikut:</strong><ul class="mb-0 mt-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div>
            <h4 class="mb-1">Input Nilai — {{ $offering->course->name }}</h4>
            <p class="text-muted mb-0">{{ $offering->semester->name }} · Kelas {{ $offering->class_code }} · {{ $offering->course->sks }} SKS</p>
         </div>
         <div class="d-flex gap-2">
            @if (in_array(auth()->user()->role?->slug, ['super-admin', 'admin', 'admin-akademik', 'admin-prodi', 'dosen'], true))
               <form action="{{ route('course-grades.finalize-offering', $offering) }}" method="POST" onsubmit="return confirm('Finalisasi semua nilai kelas ini? Nilai terkunci setelah finalisasi.')">@csrf<button class="btn btn-warning">Finalisasi Kelas</button></form>
            @endif
            <a href="{{ route('course-grades.index') }}" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Kembali</a>
         </div>
      </div>

      @if ($totalWeight != 100)
         <div class="alert alert-warning">Total bobot komponen aktif saat ini <strong>{{ $totalWeight }}%</strong>. Lengkapi komponen hingga tepat 100% sebelum menginput nilai atau finalisasi.</div>
      @endif

      <form action="{{ route('course-grades.scores.store', $offering) }}" method="POST">
         @csrf
         <div class="card">
            <div class="card-header border-bottom d-flex justify-content-between align-items-center">
               <h5 class="card-title mb-0">Nilai Komponen per Mahasiswa</h5>
               @if ($canInput && $totalWeight == 100)
                  <button type="submit" class="btn btn-primary"><i class="ri-save-line me-1"></i>Simpan Nilai</button>
               @endif
            </div>
            <div class="table-responsive">
               <table class="table table-hover mb-0">
                  <thead class="table-light">
                     <tr>
                        <th>NIM</th><th>Mahasiswa</th>
                        @foreach ($components as $component)
                           <th class="text-center">{{ $component->name }}<div class="fw-normal text-muted small">maks {{ rtrim(rtrim(number_format((float) $component->max_score, 2, '.', ''), '0'), '.') }} · {{ rtrim(rtrim(number_format((float) $component->weight, 2, '.', ''), '0'), '.') }}%</div></th>
                        @endforeach
                        <th class="text-center">Hasil</th>
                     </tr>
                  </thead>
                  <tbody>
                     @forelse ($participants as $participant)
                        @php
                           $studentAssessments = $assessments->get($participant->student_id, collect());
                           $grade = $grades->get($participant->student_id);
                           $locked = $grade && in_array($grade->status, ['finalized', 'published'], true);
                        @endphp
                        <tr>
                           <td><code>{{ $participant->student->nim }}</code></td>
                           <td>{{ $participant->student->name }}</td>
                           @foreach ($components as $component)
                              @php $assessment = $studentAssessments->firstWhere('assessment_component_id', $component->id); @endphp
                              <td style="min-width:120px">
                                 <input type="number" step="0.01" min="0" max="{{ $component->max_score }}" class="form-control text-center"
                                    name="scores[{{ $participant->student_id }}][{{ $component->id }}]"
                                    value="{{ old("scores.{$participant->student_id}.{$component->id}", $assessment?->score) }}"
                                    @disabled(!$canInput || $locked || $totalWeight != 100)>
                              </td>
                           @endforeach
                           <td class="text-center">
                              @if ($grade && $grade->final_score !== null)
                                 <strong>{{ $grade->final_score }} · {{ $grade->letter_grade }}</strong>
                                 <div class="badge bg-label-info mt-1">{{ \App\Models\CourseGrade::STATUSES[$grade->status] ?? $grade->status }}</div>
                              @else
                                 <span class="text-muted">Belum lengkap</span>
                              @endif
                           </td>
                        </tr>
                     @empty
                        <tr><td colspan="{{ $components->count() + 3 }}" class="text-center py-5 text-muted">Belum ada peserta aktif atau komponen aktif.</td></tr>
                     @endforelse
                  </tbody>
               </table>
            </div>
         </div>
      </form>
   </div>
@endsection
