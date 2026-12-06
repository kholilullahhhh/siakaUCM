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
         <p class="text-muted mb-0">Kartu Hasil Studi dihitung dari nilai published. Mahasiswa hanya melihat KHS yang sudah dipublikasi.</p>
      </div>

      @if ($canCompute)
         <div class="card mb-4">
            <div class="card-body">
               <div class="row g-4">
                  <div class="col-lg-7">
                     <h6 class="mb-3">Hitung KHS Mahasiswa</h6>
                     <form action="{{ route('semester-results.compute') }}" method="POST" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-md-5">
                           <label class="form-label" for="student_id">Mahasiswa</label>
                           <select class="form-select" id="student_id" name="student_id" required>
                              <option value="">Pilih mahasiswa</option>
                              @foreach ($students as $student)
                                 <option value="{{ $student->id }}">{{ $student->nim }} — {{ $student->name }}</option>
                              @endforeach
                           </select>
                        </div>
                        <div class="col-md-4">
                           <label class="form-label" for="semester_id">Semester</label>
                           <select class="form-select" id="semester_id" name="semester_id" required>
                              <option value="">Pilih semester</option>
                              @foreach ($semesters as $semester)
                                 <option value="{{ $semester->id }}">{{ $semester->name }}</option>
                              @endforeach
                           </select>
                        </div>
                        <div class="col-md-3"><button type="submit" class="btn btn-primary w-100">Hitung</button></div>
                     </form>
                  </div>
                  <div class="col-lg-5">
                     <h6 class="mb-3">Hitung Semua KHS Semester</h6>
                     <form action="{{ route('semester-results.compute-semester') }}" method="POST" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-md-8">
                           <label class="form-label" for="compute_semester_id">Semester</label>
                           <select class="form-select" id="compute_semester_id" name="semester_id" required>
                              <option value="">Pilih semester</option>
                              @foreach ($semesters as $semester)
                                 <option value="{{ $semester->id }}">{{ $semester->name }}</option>
                              @endforeach
                           </select>
                        </div>
                        <div class="col-md-4"><button type="submit" class="btn btn-outline-primary w-100">Hitung Semua</button></div>
                     </form>
                  </div>
               </div>
            </div>
         </div>
      @endif

      <div class="card">
         <div class="card-header border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Daftar KHS</h5><span class="badge bg-label-secondary">{{ $data->count() }} data</span>
         </div>
         <div class="table-responsive">
            <table class="table table-hover mb-0">
               <thead class="table-light"><tr><th>Mahasiswa</th><th>Semester</th><th class="text-center">SKS</th><th class="text-center">IPS</th><th class="text-center">IPK</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
               <tbody>
                  @forelse ($data as $item)
                     <tr>
                        <td>{{ $item->student->name }}<div class="text-muted small"><code>{{ $item->student->nim }}</code> · {{ $item->student->studyProgram?->name }}</div></td>
                        <td>{{ $item->semester->name }}</td>
                        <td class="text-center">{{ $item->total_sks }}</td>
                        <td class="text-center">{{ number_format((float) $item->ips, 2) }}</td>
                        <td class="text-center">{{ number_format((float) $item->ipk, 2) }}</td>
                        <td><span class="badge {{ $item->is_published ? 'bg-label-success' : 'bg-label-warning' }}">{{ $item->is_published ? 'Dipublikasi' : 'Belum Publikasi' }}</span></td>
                        <td>
                           <div class="d-flex justify-content-center gap-1">
                              <a href="{{ route('semester-results.show', $item) }}" class="btn btn-sm btn-outline-primary">Lihat</a>
                              @if ($item->is_published)
                                 <a href="{{ route('semester-results.print', $item) }}" class="btn btn-sm btn-outline-success">PDF</a>
                              @endif
                              @if ($canPublish && ! $item->is_published)
                                 <form action="{{ route('semester-results.publish', $item) }}" method="POST">@csrf<button class="btn btn-sm btn-success">Publikasi</button></form>
                              @endif
                           </div>
                        </td>
                     </tr>
                  @empty
                     <tr><td colspan="7" class="text-center py-5 text-muted">Belum ada KHS. Hitung dari nilai published terlebih dahulu.</td></tr>
                  @endforelse
               </tbody>
            </table>
         </div>
      </div>
   </div>
@endsection
