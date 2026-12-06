@extends('layouts/layoutMaster')

@section('title', 'Transkrip')

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      @if (session('success'))
         <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div>
            <h4 class="mb-1">Transkrip Akademik</h4>
            <p class="text-muted mb-0">{{ $student->name }} · <code>{{ $student->nim }}</code> · {{ $student->studyProgram?->faculty?->name }} · {{ $student->studyProgram?->name }}</p>
         </div>
         <div class="d-flex gap-2">
            <a href="{{ route('transcripts.print', $student) }}" class="btn btn-success"><i class="ri-printer-line me-1"></i>Cetak PDF</a>
            @if ($canSnapshot)
               <form action="{{ route('transcripts.snapshots.store', $student) }}" method="POST">@csrf<button class="btn btn-primary"><i class="ri-camera-line me-1"></i>Buat Snapshot</button></form>
            @endif
         </div>
      </div>

      <div class="row g-3 mb-4">
         <div class="col-md-3"><div class="card"><div class="card-body text-center"><span class="text-muted d-block">SKS Dihitung IPK</span><h4 class="mb-0">{{ $transcript['total_sks'] }}</h4></div></div></div>
         <div class="col-md-3"><div class="card"><div class="card-body text-center"><span class="text-muted d-block">Total Mutu</span><h4 class="mb-0">{{ number_format((float) $transcript['total_grade_points'], 2) }}</h4></div></div></div>
         <div class="col-md-3"><div class="card"><div class="card-body text-center"><span class="text-muted d-block">IPK ({{ $transcript['retake_policy'] === 'latest' ? 'terakhir' : 'terbaik' }})</span><h4 class="mb-0">{{ number_format((float) $transcript['ipk'], 2) }}</h4></div></div></div>
         <div class="col-md-3"><div class="card"><div class="card-body text-center"><span class="text-muted d-block">Status Kelulusan</span><h4 class="mb-0 text-capitalize">{{ str_replace('_', ' ', $transcript['eligibility']['status']) }}</h4></div></div></div>
      </div>

      <div class="card mb-4">
         <div class="card-header border-bottom"><h5 class="card-title mb-0">Syarat Kelulusan</h5></div>
         <div class="list-group list-group-flush">
            <div class="list-group-item d-flex justify-content-between"><span>Total SKS minimum {{ $transcript['eligibility']['checks']['total_sks']['required'] }}</span><strong>{{ $transcript['eligibility']['checks']['total_sks']['actual'] }} — {{ $transcript['eligibility']['checks']['total_sks']['passed'] ? 'Terpenuhi' : 'Belum' }}</strong></div>
            <div class="list-group-item d-flex justify-content-between"><span>IPK minimum {{ number_format((float) $transcript['eligibility']['checks']['ipk']['required'], 2) }}</span><strong>{{ number_format((float) $transcript['eligibility']['checks']['ipk']['actual'], 2) }} — {{ $transcript['eligibility']['checks']['ipk']['passed'] ? 'Terpenuhi' : 'Belum' }}</strong></div>
            <div class="list-group-item d-flex justify-content-between flex-wrap gap-2"><span>Mata kuliah wajib kurikulum</span><strong>{{ $transcript['eligibility']['checks']['required_courses']['applicable'] ? ($transcript['eligibility']['checks']['required_courses']['passed'] ? 'Terpenuhi' : 'Belum: '.implode(', ', $transcript['eligibility']['checks']['required_courses']['missing'])) : 'Tidak diterapkan (kurikulum belum terisi)' }}</strong></div>
         </div>
      </div>

      @forelse ($transcript['semesters'] as $group)
         <div class="card mb-4">
            <div class="card-header border-bottom"><h5 class="card-title mb-0">{{ $group['semester']?->name }}</h5></div>
            <div class="table-responsive">
               <table class="table table-hover mb-0">
                  <thead class="table-light"><tr><th>Kode</th><th>Mata Kuliah</th><th class="text-center">SKS</th><th class="text-center">Nilai Akhir</th><th class="text-center">Huruf</th><th class="text-center">Mutu</th><th class="text-center">IPK</th></tr></thead>
                  <tbody>
                     @foreach ($group['grades'] as $grade)
                        <tr>
                           <td><code>{{ $grade->course_code_snapshot }}</code></td>
                           <td>{{ $grade->course_name_snapshot }}</td>
                           <td class="text-center">{{ $grade->sks_snapshot }}</td>
                           <td class="text-center">{{ $grade->final_score }}</td>
                           <td class="text-center"><strong>{{ $grade->letter_grade }}</strong></td>
                           <td class="text-center">{{ number_format((int) $grade->sks_snapshot * (float) $grade->grade_point, 2) }}</td>
                           <td class="text-center">@if (in_array($grade->id, $transcript['counted_ids'], true))<span class="badge bg-label-success">Dihitung</span>@else<span class="badge bg-label-secondary">Percobaan ulang</span>@endif</td>
                        </tr>
                     @endforeach
                  </tbody>
               </table>
            </div>
         </div>
      @empty
         <div class="alert alert-info">Belum ada nilai published pada transkrip mahasiswa ini.</div>
      @endforelse

      <div class="card">
         <div class="card-header border-bottom"><h5 class="card-title mb-0">Snapshot Tersimpan</h5></div>
         <div class="list-group list-group-flush">
            @forelse ($snapshots as $snapshot)
               <div class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2">
                  <div>{{ $snapshot->generated_at?->format('d M Y H:i') }} · {{ $snapshot->total_sks }} SKS · IPK {{ number_format((float) $snapshot->ipk, 2) }} · <span class="text-capitalize">{{ str_replace('_', ' ', $snapshot->graduation_status) }}</span></div>
                  <div class="d-flex gap-1">
                     <a href="{{ route('transcripts.snapshots.show', [$student, $snapshot]) }}" class="btn btn-sm btn-outline-primary">Lihat</a>
                     <a href="{{ route('transcripts.snapshots.print', [$student, $snapshot]) }}" class="btn btn-sm btn-outline-success">PDF</a>
                  </div>
               </div>
            @empty
               <div class="list-group-item text-muted">Belum ada snapshot.</div>
            @endforelse
         </div>
      </div>
   </div>
@endsection
