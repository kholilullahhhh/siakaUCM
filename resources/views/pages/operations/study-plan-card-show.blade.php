@extends('layouts/layoutMaster')

@section('title', 'Kelola KRS')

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
            <strong>Validasi KRS gagal:</strong>
            <ul class="mb-0 mt-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
         </div>
      @endif

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div>
            <h4 class="mb-1">KRS {{ $card->student->name }}</h4>
            <p class="text-muted mb-0">{{ $card->semester->name }} · {{ $card->student->studyProgram?->name }} · Dosen wali: {{ $card->academicAdvisor?->name ?: '-' }}</p>
         </div>
         <div class="d-flex gap-2">
            @if ($card->status === 'approved')
               <a href="{{ route('study-plan-cards.print', $card) }}" class="btn btn-success"><i class="ri-printer-line me-1"></i>Cetak PDF</a>
            @endif
            <a href="{{ route('study-plan-cards.index') }}" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Kembali</a>
         </div>
      </div>

      <div class="card mb-4">
         <div class="card-body d-flex flex-wrap gap-4 align-items-center justify-content-between">
            <div>
               <span class="text-muted d-block">Status</span>
               <span class="badge bg-label-info fs-6">{{ \App\Models\StudyPlanCard::STATUSES[$card->status] ?? $card->status }}</span>
            </div>
            <div>
               <span class="text-muted d-block">Total SKS</span>
               <strong>{{ $card->total_sks }} / {{ $maxSks }} SKS</strong>
            </div>
            <div>
               <span class="text-muted d-block">Diajukan</span>
               <strong>{{ $card->submitted_at?->format('d M Y H:i') ?: '-' }}</strong>
            </div>
            @if ($card->rejection_reason)
               <div class="text-danger"><span class="text-muted d-block">Alasan terakhir</span><strong>{{ $card->rejection_reason }}</strong></div>
            @endif
         </div>
      </div>

      <div class="card mb-4">
         <div class="card-header border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Mata Kuliah Terpilih</h5>
            @if ($canEdit && in_array($card->status, \App\Models\StudyPlanCard::EDITABLE_STATUSES, true))
               <form action="{{ route('study-plan-cards.submit', $card) }}" method="POST">@csrf<button type="submit" class="btn btn-primary">Ajukan KRS</button></form>
            @endif
         </div>
         <div class="table-responsive">
            <table class="table table-hover mb-0">
               <thead class="table-light"><tr><th>Kode</th><th>Mata Kuliah</th><th>Kelas</th><th>Jadwal</th><th class="text-center">SKS</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
               <tbody>
                  @forelse ($card->details as $detail)
                     <tr>
                        <td><code>{{ $detail->classOffering->course->code }}</code></td>
                        <td>{{ $detail->classOffering->course->name }}</td>
                        <td>{{ $detail->classOffering->class_code }}</td>
                        <td>
                           @forelse ($detail->classOffering->schedules->where('is_active', true) as $schedule)
                              <div>{{ \App\Models\Schedule::DAYS[$schedule->day_of_week] ?? $schedule->day_of_week }} {{ substr($schedule->start_time, 0, 5) }}–{{ substr($schedule->end_time, 0, 5) }} · {{ $schedule->room?->name }}</div>
                           @empty
                              <span class="text-muted">Belum terjadwal</span>
                           @endforelse
                        </td>
                        <td class="text-center">{{ $detail->sks_snapshot }}</td>
                        <td>{{ $detail->status === 'active' ? 'Dipilih' : 'Dropped' }}</td>
                        <td class="text-center">
                           @if ($canEdit && $detail->status === 'active' && in_array($card->status, \App\Models\StudyPlanCard::EDITABLE_STATUSES, true))
                              <form action="{{ route('study-plan-cards.details.drop', [$card, $detail]) }}" method="POST">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button></form>
                           @endif
                        </td>
                     </tr>
                  @empty
                     <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada mata kuliah dipilih.</td></tr>
                  @endforelse
               </tbody>
            </table>
         </div>
      </div>

      @if ($canReview && $card->status === 'submitted')
         <div class="card mb-4">
            <div class="card-header border-bottom"><h5 class="card-title mb-0">Pemeriksaan KRS</h5></div>
            <div class="card-body d-flex flex-wrap gap-4">
               <form action="{{ route('study-plan-cards.approve', $card) }}" method="POST">@csrf<button type="submit" class="btn btn-success">Setujui & Buat Peserta</button></form>
               <form action="{{ route('study-plan-cards.reject', $card) }}" method="POST" class="d-flex gap-2">@csrf<input type="text" name="reason" class="form-control" placeholder="Alasan penolakan" required><button type="submit" class="btn btn-danger">Tolak</button></form>
               <form action="{{ route('study-plan-cards.revise', $card) }}" method="POST" class="d-flex gap-2">@csrf<input type="text" name="reason" class="form-control" placeholder="Alasan revisi" required><button type="submit" class="btn btn-warning">Minta Revisi</button></form>
            </div>
         </div>
      @endif

      @if ($canReopen && $card->status === 'approved')
         <div class="card mb-4">
            <div class="card-header border-bottom"><h5 class="card-title mb-0">Buka Kembali KRS Approved</h5></div>
            <div class="card-body">
               <form action="{{ route('study-plan-cards.reopen', $card) }}" method="POST" class="d-flex gap-2">@csrf<input type="text" name="reason" class="form-control" placeholder="Alasan pembukaan kembali" required><button type="submit" class="btn btn-warning">Buka Kembali</button></form>
            </div>
         </div>
      @endif

      <div class="card mb-4">
         <div class="card-header border-bottom"><h5 class="card-title mb-0">Kelas Tersedia Semester Ini</h5></div>
         <div class="table-responsive">
            <table class="table table-hover mb-0">
               <thead class="table-light"><tr><th>Kode</th><th>Mata Kuliah</th><th>Kelas</th><th>Dosen</th><th>Jadwal</th><th class="text-center">SKS</th><th class="text-center">Kuota</th><th class="text-center">Aksi</th></tr></thead>
               <tbody>
                  @forelse ($availableOfferings as $offering)
                     <tr>
                        <td><code>{{ $offering->course->code }}</code></td>
                        <td>{{ $offering->course->name }}</td>
                        <td>{{ $offering->class_code }}</td>
                        <td>{{ $offering->teachingAssignments->where('is_active', true)->pluck('lecturer.name')->implode(', ') ?: '-' }}</td>
                        <td>
                           @forelse ($offering->schedules->where('is_active', true) as $schedule)
                              <div>{{ \App\Models\Schedule::DAYS[$schedule->day_of_week] ?? $schedule->day_of_week }} {{ substr($schedule->start_time, 0, 5) }}–{{ substr($schedule->end_time, 0, 5) }}</div>
                           @empty
                              <span class="text-muted">Belum terjadwal</span>
                           @endforelse
                        </td>
                        <td class="text-center">{{ $offering->course->sks }}</td>
                        <td class="text-center">{{ $offering->active_participants_count ?? 0 }}/{{ $offering->capacity }}</td>
                        <td class="text-center">
                           @if ($canEdit && in_array($card->status, \App\Models\StudyPlanCard::EDITABLE_STATUSES, true))
                              <form action="{{ route('study-plan-cards.details.store', $card) }}" method="POST">@csrf<input type="hidden" name="class_offering_id" value="{{ $offering->id }}"><button type="submit" class="btn btn-sm btn-primary">Tambah</button></form>
                           @endif
                        </td>
                     </tr>
                  @empty
                     <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada kelas tersedia untuk program studi/semester ini.</td></tr>
                  @endforelse
               </tbody>
            </table>
         </div>
      </div>

      <div class="card">
         <div class="card-header border-bottom"><h5 class="card-title mb-0">Riwayat KRS</h5></div>
         <div class="list-group list-group-flush">
            @forelse ($card->histories as $history)
               <div class="list-group-item d-flex justify-content-between gap-3 flex-wrap">
                  <div><strong>{{ $history->action }}</strong> <span class="text-muted">{{ $history->from_status ?: '-' }} → {{ $history->to_status ?: '-' }}</span>
                     @if ($history->notes)<div class="text-muted small">{{ $history->notes }}</div>@endif
                  </div>
                  <div class="text-muted small">{{ $history->actedBy?->name ?: 'Sistem' }} · {{ $history->created_at?->format('d M Y H:i') }}</div>
               </div>
            @empty
               <div class="list-group-item text-muted">Belum ada riwayat.</div>
            @endforelse
         </div>
      </div>
   </div>
@endsection
