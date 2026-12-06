@extends('layouts/layoutMaster')

@section('title', $title)

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      @if (session('success'))
         <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif
      @if (session('error'))
         <div class="alert alert-danger alert-dismissible fade show" role="alert">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif
      @if ($errors->any())
         <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Periksa kembali data berikut:</strong>
            <ul class="mb-0 mt-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
         </div>
      @endif

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div>
            <h4 class="mb-1">{{ $title }}</h4>
            <p class="text-muted mb-0">{{ $approvalMode ? 'KRS yang menunggu pemeriksaan dosen wali/admin.' : 'Kartu Rencana Studi mahasiswa per semester.' }}</p>
         </div>
         @unless($approvalMode)
            <a href="{{ route('study-plan-cards.create') }}" class="btn btn-primary"><i class="ri-add-line me-1"></i>Tambah</a>
         @endunless
      </div>

      @unless($approvalMode)
         <div class="card mb-4">
            <div class="card-body">
               <form method="GET" action="{{ route('study-plan-cards.index') }}" class="row g-3 align-items-end">
                  <div class="col-md-5">
                     <label class="form-label" for="semester_id">Semester</label>
                     <select class="form-select" id="semester_id" name="semester_id">
                        <option value="">Semua</option>
                        @foreach ($semesters as $semester)
                           <option value="{{ $semester->id }}" @selected((string) ($filterValues['semester_id'] ?? '') === (string) $semester->id)>{{ $semester->name }}</option>
                        @endforeach
                     </select>
                  </div>
                  <div class="col-md-4">
                     <label class="form-label" for="status">Status</label>
                     <select class="form-select" id="status" name="status">
                        <option value="">Semua</option>
                        @foreach (\App\Models\StudyPlanCard::STATUSES as $value => $label)
                           <option value="{{ $value }}" @selected(($filterValues['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                     </select>
                  </div>
                  <div class="col-md-3 d-flex gap-2">
                     <button type="submit" class="btn btn-primary"><i class="ri-search-line me-1"></i>Filter</button>
                     <a href="{{ route('study-plan-cards.index') }}" class="btn btn-outline-secondary">Reset</a>
                  </div>
               </form>
            </div>
         </div>
      @endunless

      <div class="card">
         <div class="card-header border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Daftar {{ $title }}</h5>
            <span class="badge bg-label-secondary">{{ $data->count() }} data</span>
         </div>
         <div class="table-responsive">
            <table class="table table-hover mb-0">
               <thead class="table-light">
                  <tr>
                     <th>NIM</th><th>Mahasiswa</th><th>Semester</th><th>Dosen Wali</th><th class="text-center">MK</th><th class="text-center">SKS</th><th>Status</th><th class="text-center">Aksi</th>
                  </tr>
               </thead>
               <tbody>
                  @forelse ($data as $item)
                     <tr>
                        <td><code>{{ $item->student->nim }}</code></td>
                        <td>{{ $item->student->name }}<div class="text-muted small">{{ $item->student->studyProgram?->name }}</div></td>
                        <td>{{ $item->semester->name }}</td>
                        <td>{{ $item->academicAdvisor?->name ?: '-' }}</td>
                        <td class="text-center">{{ $item->active_details_count }}</td>
                        <td class="text-center">{{ $item->total_sks }}</td>
                        <td><span class="badge bg-label-info">{{ \App\Models\StudyPlanCard::STATUSES[$item->status] ?? $item->status }}</span></td>
                        <td>
                           <div class="d-flex flex-wrap justify-content-center gap-1">
                              <a href="{{ route('study-plan-cards.show', $item) }}" class="btn btn-sm btn-outline-primary">Kelola</a>
                              @if ($item->status === 'approved')
                                 <a href="{{ route('study-plan-cards.print', $item) }}" class="btn btn-sm btn-outline-success">Cetak PDF</a>
                              @endif
                              @if ($approvalMode)
                                 <form action="{{ route('study-plan-cards.approve', $item) }}" method="POST">@csrf<button type="submit" class="btn btn-sm btn-success">Setujui</button></form>
                                 <form action="{{ route('study-plan-cards.reject', $item) }}" method="POST" class="d-flex gap-1">@csrf<input type="text" name="reason" class="form-control form-control-sm" placeholder="Alasan tolak" required><button type="submit" class="btn btn-sm btn-danger">Tolak</button></form>
                                 <form action="{{ route('study-plan-cards.revise', $item) }}" method="POST" class="d-flex gap-1">@csrf<input type="text" name="reason" class="form-control form-control-sm" placeholder="Alasan revisi" required><button type="submit" class="btn btn-sm btn-warning">Revisi</button></form>
                              @endif
                           </div>
                        </td>
                     </tr>
                  @empty
                     <tr><td colspan="8" class="text-center py-5 text-muted">Belum ada KRS.</td></tr>
                  @endforelse
               </tbody>
            </table>
         </div>
      </div>
   </div>
@endsection
