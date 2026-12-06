<div class="col-12">
   <div class="card">
      <div class="card-header border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
         <h5 class="card-title mb-0">Ringkasan SIAKA</h5>
         <span class="badge bg-label-primary">{{ $siakaSummary['active_semester']?->name ?? 'Belum ada semester aktif' }}</span>
      </div>
      <div class="card-body">
         <div class="row g-3 text-center">
            <div class="col-md-2 col-6"><span class="text-muted d-block">Mahasiswa</span><h4 class="mb-0">{{ $siakaSummary['students_count'] }}</h4></div>
            <div class="col-md-2 col-6"><span class="text-muted d-block">Dosen</span><h4 class="mb-0">{{ $siakaSummary['lecturers_count'] }}</h4></div>
            <div class="col-md-2 col-6"><span class="text-muted d-block">KRS Menunggu</span><h4 class="mb-0">{{ $siakaSummary['pending_krs_count'] }}</h4></div>
            <div class="col-md-2 col-6"><span class="text-muted d-block">Tagihan Aktif</span><h4 class="mb-0">{{ $siakaSummary['unpaid_bills_count'] }}</h4></div>
            <div class="col-md-2 col-6"><span class="text-muted d-block">Pengumuman</span><h4 class="mb-0">{{ $siakaSummary['visible_announcements_count'] }}</h4></div>
            <div class="col-md-2 col-6"><span class="text-muted d-block">Notifikasi Baru</span><h4 class="mb-0">{{ $siakaSummary['unread_notifications_count'] }}</h4></div>
         </div>
      </div>
   </div>
</div>
