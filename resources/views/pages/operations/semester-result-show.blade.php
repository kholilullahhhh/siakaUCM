@extends('layouts/layoutMaster')

@section('title', 'KHS')

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div>
            <h4 class="mb-1">Kartu Hasil Studi</h4>
            <p class="text-muted mb-0">{{ $result->semester->name }} · {{ $result->student->studyProgram?->name }}</p>
         </div>
         <div class="d-flex gap-2">
            @if ($result->is_published)
               <a href="{{ route('semester-results.print', $result) }}" class="btn btn-success"><i class="ri-printer-line me-1"></i>Cetak PDF</a>
            @endif
            <a href="{{ route('semester-results.index') }}" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Kembali</a>
         </div>
      </div>

      <div class="card mb-4">
         <div class="card-body row g-3 text-center">
            <div class="col-md-3"><span class="text-muted d-block">NIM</span><strong>{{ $result->student->nim }}</strong></div>
            <div class="col-md-3"><span class="text-muted d-block">Mahasiswa</span><strong>{{ $result->student->name }}</strong></div>
            <div class="col-md-2"><span class="text-muted d-block">Total SKS</span><strong>{{ $result->total_sks }}</strong></div>
            <div class="col-md-2"><span class="text-muted d-block">IPS</span><strong>{{ number_format((float) $result->ips, 2) }}</strong></div>
            <div class="col-md-2"><span class="text-muted d-block">IPK Kumulatif</span><strong>{{ number_format((float) $result->ipk, 2) }}</strong></div>
         </div>
      </div>

      <div class="card">
         <div class="table-responsive">
            <table class="table table-hover mb-0">
               <thead class="table-light"><tr><th>Kode</th><th>Mata Kuliah</th><th class="text-center">SKS</th><th class="text-center">Nilai Akhir</th><th class="text-center">Huruf</th><th class="text-center">Mutu</th></tr></thead>
               <tbody>
                  @forelse ($grades as $grade)
                     <tr>
                        <td><code>{{ $grade->course_code_snapshot }}</code></td>
                        <td>{{ $grade->course_name_snapshot }}</td>
                        <td class="text-center">{{ $grade->sks_snapshot }}</td>
                        <td class="text-center">{{ $grade->final_score }}</td>
                        <td class="text-center"><strong>{{ $grade->letter_grade }}</strong></td>
                        <td class="text-center">{{ number_format((int) $grade->sks_snapshot * (float) $grade->grade_point, 2) }}</td>
                     </tr>
                  @empty
                     <tr><td colspan="6" class="text-center py-5 text-muted">Belum ada nilai published pada semester ini.</td></tr>
                  @endforelse
               </tbody>
            </table>
         </div>
      </div>
   </div>
@endsection
