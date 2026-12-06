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
         <p class="text-muted mb-0">Finalisasi mengunci nilai. Publikasi dan reopen hanya oleh admin prodi/akademik dengan alasan untuk reopen.</p>
      </div>

      <div class="card mb-4">
         <div class="card-header border-bottom"><h5 class="card-title mb-0">Finalisasi per Kelas</h5></div>
         <div class="table-responsive">
            <table class="table table-hover mb-0">
               <thead class="table-light"><tr><th>Semester</th><th>Mata Kuliah</th><th>Kelas</th><th class="text-center">Aksi</th></tr></thead>
               <tbody>
                  @forelse ($offerings as $offering)
                     <tr>
                        <td>{{ $offering->semester->name }}</td>
                        <td>{{ $offering->course->name }} <code>{{ $offering->course->code }}</code></td>
                        <td>{{ $offering->class_code }}</td>
                        <td class="text-center">
                           <div class="d-flex justify-content-center gap-1">
                              <a href="{{ route('course-grades.gradebook', $offering) }}" class="btn btn-sm btn-outline-primary">Buka Nilai</a>
                              @if (in_array(auth()->user()->role?->slug, ['super-admin', 'admin', 'admin-akademik', 'admin-prodi', 'dosen'], true))
                                 <form action="{{ route('course-grades.finalize-offering', $offering) }}" method="POST">@csrf<button class="btn btn-sm btn-warning">Finalisasi</button></form>
                              @endif
                              @if ($canPublish)
                                 <form action="{{ route('course-grades.publish-offering', $offering) }}" method="POST">@csrf<button class="btn btn-sm btn-success">Publikasi Kelas</button></form>
                              @endif
                           </div>
                        </td>
                     </tr>
                  @empty
                     <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada kelas.</td></tr>
                  @endforelse
               </tbody>
            </table>
         </div>
      </div>

      <div class="card">
         <div class="card-header border-bottom"><h5 class="card-title mb-0">Nilai per Mahasiswa</h5></div>
         <div class="table-responsive">
            <table class="table table-hover mb-0">
               <thead class="table-light"><tr><th>Mahasiswa</th><th>Mata Kuliah</th><th>Kelas</th><th class="text-center">Akhir</th><th class="text-center">Huruf</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
               <tbody>
                  @forelse ($grades as $grade)
                     <tr>
                        <td>{{ $grade->student->name }}<div class="text-muted small"><code>{{ $grade->student->nim }}</code></div></td>
                        <td>{{ $grade->course_name_snapshot }} <code>{{ $grade->course_code_snapshot }}</code></td>
                        <td>{{ $grade->classOffering->class_code }}</td>
                        <td class="text-center">{{ $grade->final_score ?? '-' }}</td>
                        <td class="text-center">{{ $grade->letter_grade ?: '-' }}</td>
                        <td><span class="badge bg-label-info">{{ \App\Models\CourseGrade::STATUSES[$grade->status] ?? $grade->status }}</span></td>
                        <td>
                           <div class="d-flex flex-wrap justify-content-center gap-1">
                              @if ($grade->status === 'draft' && in_array(auth()->user()->role?->slug, ['super-admin', 'admin', 'admin-akademik', 'admin-prodi', 'dosen'], true))
                                 <form action="{{ route('course-grades.finalize-student', $grade) }}" method="POST">@csrf<button class="btn btn-sm btn-warning">Finalisasi</button></form>
                              @endif
                              @if ($canPublish && $grade->status === 'finalized')
                                 <form action="{{ route('course-grades.publish-student', $grade) }}" method="POST">@csrf<button class="btn btn-sm btn-success">Publikasi</button></form>
                              @endif
                              @if ($canPublish && in_array($grade->status, ['finalized', 'published'], true))
                                 <form action="{{ route('course-grades.reopen', $grade) }}" method="POST" class="d-flex gap-1">@csrf<input type="text" name="reason" class="form-control form-control-sm" placeholder="Alasan reopen" required><button class="btn btn-sm btn-danger">Reopen</button></form>
                              @endif
                           </div>
                        </td>
                     </tr>
                  @empty
                     <tr><td colspan="7" class="text-center py-5 text-muted">Belum ada nilai mahasiswa.</td></tr>
                  @endforelse
               </tbody>
            </table>
         </div>
      </div>
   </div>
@endsection
