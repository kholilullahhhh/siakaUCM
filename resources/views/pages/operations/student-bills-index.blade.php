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

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div><h4 class="mb-1">{{ $title }}</h4><p class="text-muted mb-0">{{ $description }}</p></div>
         @if ($canGenerate)
            <a href="{{ route('student-bills.create') }}" class="btn btn-primary"><i class="ri-add-line me-1"></i>Tambah Tagihan</a>
         @endif
      </div>

      @if ($canGenerate)
         <div class="card mb-4">
            <div class="card-header border-bottom"><h5 class="card-title mb-0">Generate Tagihan per Semester</h5></div>
            <div class="card-body">
               <form action="{{ route('student-bills.generate') }}" method="POST" class="row g-3 align-items-end">
                  @csrf
                  <div class="col-md-3">
                     <label class="form-label" for="gen_semester_id">Semester</label>
                     <select class="form-select" id="gen_semester_id" name="semester_id" required>
                        <option value="">Pilih semester</option>
                        @foreach ($semesters as $semester)<option value="{{ $semester->id }}">{{ $semester->name }}</option>@endforeach
                     </select>
                  </div>
                  <div class="col-md-3">
                     <label class="form-label" for="gen_billing_type_id">Jenis Tagihan</label>
                     <select class="form-select" id="gen_billing_type_id" name="billing_type_id" required>
                        <option value="">Pilih jenis</option>
                        @foreach ($billingTypes->where('is_active', true) as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach
                     </select>
                  </div>
                  <div class="col-md-3">
                     <label class="form-label" for="gen_study_program_id">Program Studi (opsional)</label>
                     <select class="form-select" id="gen_study_program_id" name="study_program_id">
                        <option value="">Semua mahasiswa aktif</option>
                        @foreach ($studyPrograms as $program)<option value="{{ $program->id }}">{{ $program->name }}</option>@endforeach
                     </select>
                  </div>
                  <div class="col-md-2">
                     <label class="form-label" for="gen_due_date">Jatuh Tempo</label>
                     <input type="date" class="form-control" id="gen_due_date" name="due_date">
                  </div>
                  <div class="col-md-1"><button type="submit" class="btn btn-outline-primary w-100">Generate</button></div>
               </form>
            </div>
         </div>
      @endif

      <div class="card mb-4">
         <div class="card-body">
            <form method="GET" action="{{ route('student-bills.index') }}" class="row g-3 align-items-end">
               <div class="col-md-4"><label class="form-label">Cari Mahasiswa</label><input type="text" class="form-control" name="search" value="{{ $filterValues['search'] ?? '' }}" placeholder="NIM atau nama"></div>
               <div class="col-md-3">
                  <label class="form-label">Semester</label>
                  <select class="form-select" name="semester_id"><option value="">Semua</option>@foreach ($semesters as $semester)<option value="{{ $semester->id }}" @selected((string) ($filterValues['semester_id'] ?? '') === (string) $semester->id)>{{ $semester->name }}</option>@endforeach</select>
               </div>
               <div class="col-md-3">
                  <label class="form-label">Status</label>
                  <select class="form-select" name="status"><option value="">Semua</option>@foreach (\App\Models\StudentBill::STATUSES as $value => $label)<option value="{{ $value }}" @selected(($filterValues['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select>
               </div>
               <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary">Filter</button><a href="{{ route('student-bills.index') }}" class="btn btn-outline-secondary">Reset</a></div>
            </form>
         </div>
      </div>

      <div class="card">
         <div class="card-header border-bottom d-flex justify-content-between align-items-center"><h5 class="card-title mb-0">Daftar Tagihan</h5><span class="badge bg-label-secondary">{{ $data->count() }} data</span></div>
         <div class="table-responsive">
            <table class="table table-hover mb-0">
               <thead class="table-light"><tr><th>Mahasiswa</th><th>Semester</th><th>Jenis</th><th class="text-end">Nominal</th><th class="text-end">Terverifikasi</th><th>Jatuh Tempo</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
               <tbody>
                  @forelse ($data as $item)
                     <tr>
                        <td>{{ $item->student->name }}<div class="text-muted small"><code>{{ $item->student->nim }}</code></div></td>
                        <td>{{ $item->semester->name }}</td>
                        <td>{{ $item->billingType->name }}</td>
                        <td class="text-end">{{ number_format((float) $item->amount, 2) }}</td>
                        <td class="text-end">{{ number_format((float) ($item->verified_amount ?? 0), 2) }}</td>
                        <td>{{ $item->due_date?->format('d M Y') ?: '-' }}</td>
                        <td><span class="badge bg-label-info">{{ \App\Models\StudentBill::STATUSES[$item->status] ?? $item->status }}</span></td>
                        <td>
                           <div class="d-flex justify-content-center gap-1">
                              <a href="{{ route('payment-records.index', ['student_bill_id' => $item->id]) }}" class="btn btn-sm btn-outline-primary">Pembayaran</a>
                              <a href="{{ route('payment-records.create', ['student_bill_id' => $item->id]) }}" class="btn btn-sm btn-success">Bayar</a>
                              @if ($canGenerate)
                                 <a href="{{ route('student-bills.edit', $item) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                              @endif
                           </div>
                        </td>
                     </tr>
                  @empty
                     <tr><td colspan="8" class="text-center py-5 text-muted">Belum ada tagihan.</td></tr>
                  @endforelse
               </tbody>
            </table>
         </div>
      </div>
   </div>
@endsection
