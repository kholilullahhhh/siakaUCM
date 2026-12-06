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
         @if (in_array(auth()->user()->role?->slug, ['super-admin', 'admin', 'admin-akademik', 'admin-prodi', 'dosen'], true))
            <a href="{{ route('attendance-sessions.create') }}" class="btn btn-primary"><i class="ri-add-line me-1"></i>Tambah Sesi</a>
         @endif
      </div>

      <div class="card">
         <div class="card-header border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Daftar Sesi</h5><span class="badge bg-label-secondary">{{ $data->count() }} data</span>
         </div>
         <div class="table-responsive">
            <table class="table table-hover mb-0">
               <thead class="table-light"><tr><th>Tanggal</th><th>Pertemuan</th><th>Mata Kuliah</th><th>Kelas</th><th>Topik</th><th>Status</th><th class="text-center">Catatan</th><th class="text-center">Aksi</th></tr></thead>
               <tbody>
                  @forelse ($data as $item)
                     <tr>
                        <td>{{ $item->session_date?->format('d M Y') }}</td>
                        <td>{{ $item->meeting_no }}</td>
                        <td>{{ $item->classOffering->course?->name }}</td>
                        <td>{{ $item->classOffering->class_code }}</td>
                        <td>{{ $item->topic ?: '-' }}</td>
                        <td><span class="badge bg-label-info">{{ \App\Models\AttendanceSession::STATUSES[$item->status] ?? $item->status }}</span></td>
                        <td class="text-center">{{ $item->attendances_count }}</td>
                        <td>
                           <div class="d-flex flex-wrap justify-content-center gap-1">
                              <a href="{{ route('attendance-sessions.manage', $item) }}" class="btn btn-sm btn-primary">Kelola</a>
                              @if (in_array(auth()->user()->role?->slug, ['super-admin', 'admin', 'admin-akademik', 'admin-prodi', 'dosen'], true))
                                 @if ($item->status === 'scheduled')
                                    <form action="{{ route('attendance-sessions.open', $item) }}" method="POST">@csrf<button class="btn btn-sm btn-success">Buka</button></form>
                                 @endif
                                 @if ($item->status === 'open')
                                    <form action="{{ route('attendance-sessions.close', $item) }}" method="POST">@csrf<button class="btn btn-sm btn-warning">Tutup</button></form>
                                 @endif
                                 <a href="{{ route('attendance-sessions.edit', $item) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                 @if ($item->attendances_count === 0)
                                    <form action="{{ route('attendance-sessions.destroy', $item) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus sesi ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form>
                                 @endif
                              @endif
                           </div>
                        </td>
                     </tr>
                  @empty
                     <tr><td colspan="8" class="text-center py-5 text-muted">Belum ada sesi presensi.</td></tr>
                  @endforelse
               </tbody>
            </table>
         </div>
      </div>
   </div>
@endsection
