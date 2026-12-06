@extends('layouts/layoutMaster')

@section('title', $title)

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      @if (session('success'))
         <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
         </div>
      @endif
      @if (session('error'))
         <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
         </div>
      @endif
      @if ($errors->any())
         <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Periksa kembali data berikut:</strong>
            <ul class="mb-0 mt-1">
               @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
               @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
         </div>
      @endif

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div>
            <h4 class="mb-1">{{ $title }}</h4>
            <p class="text-muted mb-0">Registrasi semester mahasiswa satu langkah: draft → diajukan → disetujui/ditolak.</p>
         </div>
         <a href="{{ route('student-registrations.create') }}" class="btn btn-primary">
            <i class="ri-add-line me-1"></i> Tambah
         </a>
      </div>

      <div class="card mb-4">
         <div class="card-body">
            <form method="GET" action="{{ route('student-registrations.index') }}" class="row g-3 align-items-end">
               <div class="col-md-4">
                  <label class="form-label" for="search">Cari Mahasiswa</label>
                  <input type="text" class="form-control" id="search" name="search" value="{{ $filterValues['search'] ?? '' }}" placeholder="NIM atau nama">
               </div>
               <div class="col-md-3">
                  <label class="form-label" for="semester_id">Semester</label>
                  <select class="form-select" id="semester_id" name="semester_id">
                     <option value="">Semua</option>
                     @foreach ($semesters as $semester)
                        <option value="{{ $semester->id }}" @selected((string) ($filterValues['semester_id'] ?? '') === (string) $semester->id)>{{ $semester->name }}</option>
                     @endforeach
                  </select>
               </div>
               <div class="col-md-3">
                  <label class="form-label" for="status">Status</label>
                  <select class="form-select" id="status" name="status">
                     <option value="">Semua</option>
                     @foreach (\App\Models\StudentRegistration::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(($filterValues['status'] ?? '') === $value)>{{ $label }}</option>
                     @endforeach
                  </select>
               </div>
               <div class="col-md-2 d-flex gap-2">
                  <button type="submit" class="btn btn-primary"><i class="ri-search-line me-1"></i>Filter</button>
                  <a href="{{ route('student-registrations.index') }}" class="btn btn-outline-secondary">Reset</a>
               </div>
            </form>
         </div>
      </div>

      <div class="card">
         <div class="card-header border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Daftar Registrasi</h5>
            <span class="badge bg-label-secondary">{{ $data->count() }} data</span>
         </div>
         <div class="table-responsive">
            <table class="table table-hover mb-0">
               <thead class="table-light">
                  <tr>
                     <th>NIM</th>
                     <th>Mahasiswa</th>
                     <th>Program Studi</th>
                     <th>Semester</th>
                     <th>Status</th>
                     <th>Keterangan</th>
                     <th class="text-center">Aksi</th>
                  </tr>
               </thead>
               <tbody>
                  @forelse ($data as $item)
                     <tr>
                        <td><code>{{ $item->student->nim }}</code></td>
                        <td>{{ $item->student->name }}</td>
                        <td>{{ $item->student->studyProgram?->name }}</td>
                        <td>{{ $item->semester->name }}</td>
                        <td><span class="badge bg-label-info">{{ \App\Models\StudentRegistration::STATUSES[$item->status] ?? $item->status }}</span></td>
                        <td>{{ $item->notes ?: '-' }}</td>
                        <td>
                           <div class="d-flex flex-wrap justify-content-center gap-1">
                              @if (in_array($item->status, ['draft', 'rejected'], true))
                                 <form action="{{ route('student-registrations.submit', $item) }}" method="POST">@csrf
                                    <button type="submit" class="btn btn-sm btn-primary">Ajukan</button>
                                 </form>
                                 <a href="{{ route('student-registrations.edit', $item) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                 <form action="{{ route('student-registrations.destroy', $item) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus registrasi ini?')">@csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                 </form>
                              @endif
                              @if ($item->status === 'submitted' && in_array(auth()->user()->role?->slug, ['super-admin', 'admin', 'admin-akademik', 'admin-prodi'], true))
                                 <form action="{{ route('student-registrations.approve', $item) }}" method="POST">@csrf
                                    <button type="submit" class="btn btn-sm btn-success">Setujui</button>
                                 </form>
                                 <form action="{{ route('student-registrations.reject', $item) }}" method="POST" class="d-flex gap-1">@csrf
                                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Alasan ditolak" required>
                                    <button type="submit" class="btn btn-sm btn-danger">Tolak</button>
                                 </form>
                              @endif
                           </div>
                        </td>
                     </tr>
                  @empty
                     <tr><td colspan="7" class="text-center py-5 text-muted">Belum ada registrasi semester.</td></tr>
                  @endforelse
               </tbody>
            </table>
         </div>
      </div>
   </div>
@endsection
