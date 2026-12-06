@extends('layouts/layoutMaster')

@section('title', $title)

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      @if (session('success'))
         <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif
      @if ($errors->any())
         <div class="alert alert-danger alert-dismissible fade show" role="alert"><strong>Periksa kembali:</strong><ul class="mb-0 mt-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif

      <div class="mb-4">
         <h4 class="mb-1">{{ $title }}</h4>
         <p class="text-muted mb-0">{{ $studentMode ? 'Nilai yang sudah dipublikasi oleh program studi.' : 'Pilih kelas diampu untuk menginput nilai komponen.' }}</p>
      </div>

      <div class="card">
         <div class="table-responsive">
            <table class="table table-hover mb-0">
               <thead class="table-light">
                  <tr>
                     @if ($studentMode)
                        <th>Semester</th><th>Kode</th><th>Mata Kuliah</th><th class="text-center">SKS</th><th class="text-center">Nilai Akhir</th><th class="text-center">Huruf</th><th class="text-center">Mutu</th>
                     @else
                        <th>Semester</th><th>Mata Kuliah</th><th>Kelas</th><th class="text-center">Peserta</th><th class="text-center">Total Bobot</th><th>Status Nilai</th><th class="text-center">Aksi</th>
                     @endif
                  </tr>
               </thead>
               <tbody>
                  @if ($studentMode)
                     @forelse ($grades as $grade)
                        <tr>
                           <td>{{ $grade->semester->name }}</td>
                           <td><code>{{ $grade->course_code_snapshot }}</code></td>
                           <td>{{ $grade->course_name_snapshot }}</td>
                           <td class="text-center">{{ $grade->sks_snapshot }}</td>
                           <td class="text-center">{{ $grade->final_score }}</td>
                           <td class="text-center"><strong>{{ $grade->letter_grade }}</strong></td>
                           <td class="text-center">{{ $grade->grade_point }}</td>
                        </tr>
                     @empty
                        <tr><td colspan="7" class="text-center py-5 text-muted">Belum ada nilai terpublikasi.</td></tr>
                     @endforelse
                  @else
                     @forelse ($offerings as $offering)
                        @php
                           $totalWeight = round((float) $offering->assessmentComponents->where('is_active', true)->sum('weight'), 2);
                           $finalCount = $offering->courseGrades->where('status', 'finalized')->count();
                           $publishedCount = $offering->courseGrades->where('status', 'published')->count();
                        @endphp
                        <tr>
                           <td>{{ $offering->semester->name }}</td>
                           <td>{{ $offering->course->name }}<div class="text-muted small"><code>{{ $offering->course->code }}</code> · {{ $offering->course->sks }} SKS</div></td>
                           <td>{{ $offering->class_code }}</td>
                           <td class="text-center">{{ $offering->active_participants_count ?? 0 }}</td>
                           <td class="text-center"><span class="badge {{ $totalWeight == 100 ? 'bg-label-success' : 'bg-label-warning' }}">{{ $totalWeight }}%</span></td>
                           <td>Final: {{ $finalCount }} · Publikasi: {{ $publishedCount }}</td>
                           <td class="text-center"><a href="{{ route('course-grades.gradebook', $offering) }}" class="btn btn-sm btn-primary">Input Nilai</a></td>
                        </tr>
                     @empty
                        <tr><td colspan="7" class="text-center py-5 text-muted">Belum ada kelas yang dapat dinilai.</td></tr>
                     @endforelse
                  @endif
               </tbody>
            </table>
         </div>
      </div>
   </div>
@endsection
