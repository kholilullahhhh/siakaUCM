@extends('layouts/layoutMaster')

@section('title', 'Snapshot Transkrip')

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div>
            <h4 class="mb-1">Snapshot Transkrip</h4>
            <p class="text-muted mb-0">Dibuat {{ $snapshot->generated_at?->format('d M Y H:i') }} oleh {{ $snapshot->generatedBy?->name ?: 'Sistem' }}. Snapshot tidak berubah mengikuti nilai terbaru.</p>
         </div>
         <div class="d-flex gap-2">
            <a href="{{ route('transcripts.snapshots.print', [$snapshot->student, $snapshot]) }}" class="btn btn-success"><i class="ri-printer-line me-1"></i>Cetak PDF</a>
            <a href="{{ route('transcripts.show', $snapshot->student) }}" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Kembali ke Transkrip</a>
         </div>
      </div>

      <div class="card mb-4">
         <div class="card-body row g-3 text-center">
            <div class="col-md-3"><span class="text-muted d-block">Mahasiswa</span><strong>{{ $snapshot->student->name }}</strong></div>
            <div class="col-md-3"><span class="text-muted d-block">Total SKS</span><strong>{{ $snapshot->total_sks }}</strong></div>
            <div class="col-md-3"><span class="text-muted d-block">IPK</span><strong>{{ number_format((float) $snapshot->ipk, 2) }}</strong></div>
            <div class="col-md-3"><span class="text-muted d-block">Status Kelulusan</span><strong class="text-capitalize">{{ str_replace('_', ' ', $snapshot->graduation_status) }}</strong></div>
         </div>
      </div>

      @foreach (collect($snapshot->payload['attempts'] ?? [])->groupBy('semester') as $semesterName => $rows)
         <div class="card mb-4">
            <div class="card-header border-bottom"><h5 class="card-title mb-0">{{ $semesterName }}</h5></div>
            <div class="table-responsive">
               <table class="table table-hover mb-0">
                  <thead class="table-light"><tr><th>Kode</th><th>Mata Kuliah</th><th class="text-center">SKS</th><th class="text-center">Nilai Akhir</th><th class="text-center">Huruf</th><th class="text-center">IPK</th></tr></thead>
                  <tbody>
                     @foreach ($rows as $row)
                        <tr>
                           <td><code>{{ $row['course_code'] }}</code></td>
                           <td>{{ $row['course_name'] }}</td>
                           <td class="text-center">{{ $row['sks'] }}</td>
                           <td class="text-center">{{ $row['final_score'] }}</td>
                           <td class="text-center"><strong>{{ $row['letter_grade'] }}</strong></td>
                           <td class="text-center">{{ ($row['counted_for_ipk'] ?? false) ? 'Dihitung' : 'Percobaan ulang' }}</td>
                        </tr>
                     @endforeach
                  </tbody>
               </table>
            </div>
         </div>
      @endforeach
   </div>
@endsection
