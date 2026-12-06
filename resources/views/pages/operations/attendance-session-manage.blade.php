@extends('layouts/layoutMaster')

@section('title', 'Kelola Presensi')

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      @if (session('success'))
         <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif
      @if ($errors->any())
         <div class="alert alert-danger alert-dismissible fade show" role="alert"><strong>Periksa kembali:</strong><ul class="mb-0 mt-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div>
            <h4 class="mb-1">Presensi Pertemuan {{ $session->meeting_no }}</h4>
            <p class="text-muted mb-0">{{ $session->classOffering->course?->name }} · Kelas {{ $session->classOffering->class_code }} · {{ $session->session_date?->format('d M Y') }}</p>
         </div>
         <div class="d-flex gap-2">
            @if ($canManage && $session->status === 'scheduled')
               <form action="{{ route('attendance-sessions.open', $session) }}" method="POST">@csrf<button class="btn btn-success">Buka Sesi</button></form>
            @endif
            @if ($canManage && $session->status === 'open')
               <form action="{{ route('attendance-sessions.close', $session) }}" method="POST">@csrf<button class="btn btn-warning">Tutup Sesi</button></form>
            @endif
            <a href="{{ route('attendance-sessions.index') }}" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Kembali</a>
         </div>
      </div>

      <div class="alert alert-info">
         Status sesi: <strong>{{ \App\Models\AttendanceSession::STATUSES[$session->status] ?? $session->status }}</strong>.
         @if ($session->status === 'scheduled') Buka sesi terlebih dahulu sebelum menginput presensi.
         @elseif ($session->status === 'open') Input presensi hanya untuk peserta aktif kelas.
         @elseif ($session->status === 'closed') {{ $canCorrect ? 'Sesi ditutup. Koreksi dapat dilakukan admin prodi/akademik dengan catatan koreksi.' : 'Sesi sudah ditutup dan tidak dapat diubah.' }} @endif
      </div>

      <form action="{{ $canCorrect && $session->status === 'closed' ? route('attendance-sessions.attendances.correct', $session) : route('attendance-sessions.attendances.store', $session) }}" method="POST">
         @csrf
         @if ($canCorrect && $session->status === 'closed')
            <div class="card mb-4">
               <div class="card-body">
                  <label class="form-label" for="correction_note">Catatan Koreksi <span class="text-danger">*</span></label>
                  <textarea class="form-control @error('correction_note') is-invalid @enderror" id="correction_note" name="correction_note" rows="2" required>{{ old('correction_note') }}</textarea>
                  @error('correction_note')<div class="invalid-feedback">{{ $message }}</div>@enderror
               </div>
            </div>
         @endif

         <div class="card">
            <div class="card-header border-bottom d-flex justify-content-between align-items-center">
               <h5 class="card-title mb-0">Daftar Peserta</h5>
               @if (($canManage && $session->status === 'open') || ($canCorrect && $session->status === 'closed'))
                  <button type="submit" class="btn btn-primary"><i class="ri-save-line me-1"></i>{{ $session->status === 'closed' ? 'Simpan Koreksi' : 'Simpan Presensi' }}</button>
               @endif
            </div>
            <div class="table-responsive">
               <table class="table table-hover mb-0">
                  <thead class="table-light"><tr><th>NIM</th><th>Mahasiswa</th><th>Status Kehadiran</th><th>Keterangan</th><th>Koreksi</th></tr></thead>
                  <tbody>
                     @forelse ($participants as $participant)
                        @php $attendance = $session->attendances->firstWhere('student_id', $participant->student_id); @endphp
                        <tr>
                           <td><code>{{ $participant->student->nim }}</code></td>
                           <td>{{ $participant->student->name }}</td>
                           <td style="min-width:160px">
                              <select class="form-select" name="attendances[{{ $participant->student_id }}][status]" @disabled(!($canManage && $session->status === 'open') && !($canCorrect && $session->status === 'closed'))>
                                 @foreach ($attendanceStatuses as $value => $label)
                                    <option value="{{ $value }}" @selected(old("attendances.{$participant->student_id}.status", $attendance?->status ?? 'alpa') === $value)>{{ $label }}</option>
                                 @endforeach
                              </select>
                           </td>
                           <td><input type="text" class="form-control" name="attendances[{{ $participant->student_id }}][note]" value="{{ old("attendances.{$participant->student_id}.note", $attendance?->note) }}" @disabled(!($canManage && $session->status === 'open') && !($canCorrect && $session->status === 'closed'))></td>
                           <td class="text-muted small">{{ $attendance?->correction_note ?: '-' }}</td>
                        </tr>
                     @empty
                        <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada peserta aktif.</td></tr>
                     @endforelse
                  </tbody>
               </table>
            </div>
         </div>
      </form>
   </div>
@endsection
