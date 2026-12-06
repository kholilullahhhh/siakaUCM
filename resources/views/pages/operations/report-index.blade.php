@extends('layouts/layoutMaster')

@section('title', $title)

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div><h4 class="mb-1">{{ $title }}</h4><p class="text-muted mb-0">Data mengikuti scope role Anda dan filter yang dipilih.</p></div>
         <a href="{{ $exportRoute }}" class="btn btn-success"><i class="ri-file-excel-2-line me-1"></i>Export Excel</a>
      </div>

      @if (!empty($summary))
         <div class="row g-3 mb-4">
            @foreach ($summary as $label => $value)
               <div class="col-md-3"><div class="card"><div class="card-body text-center"><span class="text-muted d-block">{{ $label }}</span><h4 class="mb-0">{{ $value }}</h4></div></div></div>
            @endforeach
         </div>
      @endif

      <div class="card mb-4">
         <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
               <div class="col-md-3">
                  <label class="form-label">Cari</label>
                  <input type="text" class="form-control" name="search" value="{{ $filterValues['search'] ?? '' }}" placeholder="NIM/Nama/NIDN/NIP">
               </div>
               <div class="col-md-3">
                  <label class="form-label">Semester</label>
                  <select class="form-select" name="semester_id">
                     <option value="">Semua</option>
                     @foreach ($semesters as $semester)<option value="{{ $semester->id }}" @selected((string) ($filterValues['semester_id'] ?? '') === (string) $semester->id)>{{ $semester->name }}</option>@endforeach
                  </select>
               </div>
               <div class="col-md-3">
                  <label class="form-label">Program Studi</label>
                  <select class="form-select" name="study_program_id">
                     <option value="">Semua</option>
                     @foreach ($studyPrograms as $program)<option value="{{ $program->id }}" @selected((string) ($filterValues['study_program_id'] ?? '') === (string) $program->id)>{{ $program->name }}</option>@endforeach
                  </select>
               </div>
               <div class="col-md-1">
                  <label class="form-label">Status</label>
                  <input type="text" class="form-control" name="status" value="{{ $filterValues['status'] ?? '' }}">
               </div>
               <div class="col-md-2 d-flex gap-2">
                  <button type="submit" class="btn btn-primary">Filter</button>
                  <a href="{{ url()->current() }}" class="btn btn-outline-secondary">Reset</a>
               </div>
            </form>
         </div>
      </div>

      <div class="card">
         <div class="card-header border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Hasil Laporan</h5><span class="badge bg-label-secondary">{{ count($rows) }} baris</span>
         </div>
         <div class="table-responsive">
            <table class="table table-hover mb-0">
               <thead class="table-light"><tr>@foreach ($headings as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
               <tbody>
                  @forelse ($rows as $row)
                     <tr>@foreach ($row as $cell)<td>{{ $cell ?? '-' }}</td>@endforeach</tr>
                  @empty
                     <tr><td colspan="{{ count($headings) }}" class="text-center py-5 text-muted">Tidak ada data untuk filter ini.</td></tr>
                  @endforelse
               </tbody>
            </table>
         </div>
      </div>
   </div>
@endsection
